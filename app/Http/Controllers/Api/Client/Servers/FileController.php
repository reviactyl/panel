<?php

namespace App\Http\Controllers\Api\Client\Servers;

use App\Enum\JwtScope;
use App\Exceptions\Http\Connection\DaemonConnectionException;
use App\Facades\Activity;
use App\Http\Controllers\Api\Client\ClientApiController;
use App\Http\Requests\Api\Client\Servers\Files\ChmodFilesRequest;
use App\Http\Requests\Api\Client\Servers\Files\CompressFilesRequest;
use App\Http\Requests\Api\Client\Servers\Files\CopyFileRequest;
use App\Http\Requests\Api\Client\Servers\Files\CreateFolderRequest;
use App\Http\Requests\Api\Client\Servers\Files\DecompressFilesRequest;
use App\Http\Requests\Api\Client\Servers\Files\DeleteFileRequest;
use App\Http\Requests\Api\Client\Servers\Files\GetFileContentsRequest;
use App\Http\Requests\Api\Client\Servers\Files\ListFileDownloadsRequest;
use App\Http\Requests\Api\Client\Servers\Files\ListFilesRequest;
use App\Http\Requests\Api\Client\Servers\Files\PullFileRequest;
use App\Http\Requests\Api\Client\Servers\Files\RenameFileRequest;
use App\Http\Requests\Api\Client\Servers\Files\UpdateFileContentRequest;
use App\Http\Requests\Api\Client\Servers\Files\WriteFileContentRequest;
use App\Models\Server;
use App\Repositories\Agent\DaemonFileRepository;
use App\Services\Http\InternalApiRequests;
use App\Services\Nodes\NodeJWTService;
use App\Services\Servers\RecycleBinService;
use App\Transformers\Api\Client\FileObjectTransformer;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class FileController extends ClientApiController
{
    /**
     * FileController constructor.
     */
    public function __construct(
        private NodeJWTService $jwtService,
        private DaemonFileRepository $fileRepository,
    ) {
        parent::__construct();
    }

    /**
     * Returns a listing of files in a given directory.
     *
     * @throws DaemonConnectionException
     */
    public function directory(ListFilesRequest $request, Server $server): array
    {
        // The HTML response must not wait on a distant Agent or serialize a large directory.
        // On failure the browser requests this endpoint normally, without either limit.
        $initial = $request->attributes->has(InternalApiRequests::class);
        $repository = $this->fileRepository->setServer($server);
        $directory = $request->get('directory') ?? '/';
        $contents = $initial ? $repository->getDirectory($directory, 0.035) : $repository->getDirectory($directory);
        if ($initial && count($contents) > 100) {
            abort(413);
        }

        if (trim($directory, '/') === '') {
            $contents = array_values(array_filter($contents, fn ($file) => $file['name'] !== RecycleBinService::DIRECTORY));
        }

        return $this->fractal->collection($contents)
            ->transformWith($this->getTransformer(FileObjectTransformer::class))
            ->toArray();
    }

    /**
     * Return the contents of a specified file for the user.
     *
     * @throws \Throwable
     */
    public function contents(GetFileContentsRequest $request, Server $server): Response
    {
        $response = $this->fileRepository->setServer($server)->getContent(
            $request->get('file'),
            config('panel.files.max_edit_size')
        );

        Activity::event('server:file.read')->property('file', $request->get('file'))->log();

        return new Response($response, Response::HTTP_OK, ['Content-Type' => 'text/plain']);
    }

    /**
     * Generates a one-time token with a link that the user can use to
     * download a given file.
     *
     * @throws \Throwable
     */
    public function download(GetFileContentsRequest $request, Server $server): array
    {
        $token = $this->jwtService
            ->setExpiresAt(CarbonImmutable::now()->addMinutes(15))
            ->setUser($request->user())
            ->setClaims([
                'file_path' => $request->get('file'),
                'server_uuid' => $server->uuid,
            ])
            ->setScopes(JwtScope::FileDownload)
            ->handle($server->node, $request->user()->id.$server->uuid);

        Activity::event('server:file.download')->property('file', $request->get('file'))->log();

        return [
            'object' => 'signed_url',
            'attributes' => [
                'url' => sprintf(
                    '%s/download/file?token=%s',
                    $server->node->getConnectionAddress(),
                    $token->toString()
                ),
            ],
        ];
    }

    /**
     * Writes the contents of the specified file to the server.
     *
     * @throws DaemonConnectionException
     */
    public function write(WriteFileContentRequest $request, Server $server): JsonResponse
    {
        return $this->writeContent($request, $server);
    }

    public function createFile(WriteFileContentRequest $request, Server $server): JsonResponse
    {
        app(RecycleBinService::class)->write($server, $request->get('file'), $request->getContent(), true);

        Activity::event('server:file.write')->property('file', $request->get('file'))->log();

        return new JsonResponse([], Response::HTTP_NO_CONTENT);
    }

    /**
     * Updates the contents of the specified file on the server.
     *
     * @throws DaemonConnectionException
     */
    public function update(UpdateFileContentRequest $request, Server $server): JsonResponse
    {
        return $this->writeContent($request, $server);
    }

    private function writeContent(WriteFileContentRequest $request, Server $server): JsonResponse
    {
        app(RecycleBinService::class)->write($server, $request->get('file'), $request->getContent());

        Activity::event('server:file.write')->property('file', $request->get('file'))->log();

        return new JsonResponse([], Response::HTTP_NO_CONTENT);
    }

    /**
     * Creates a new folder on the server.
     *
     * @throws \Throwable
     */
    public function create(CreateFolderRequest $request, Server $server): JsonResponse
    {
        $this->fileRepository
            ->setServer($server)
            ->createDirectory($request->input('name'), $request->input('root', '/'));

        Activity::event('server:file.create-directory')
            ->property('name', $request->input('name'))
            ->property('directory', $request->input('root'))
            ->log();

        return new JsonResponse([], Response::HTTP_NO_CONTENT);
    }

    /**
     * Renames a file on the remote machine.
     *
     * @throws \Throwable
     */
    public function rename(RenameFileRequest $request, Server $server): JsonResponse
    {
        $this->fileRepository
            ->setServer($server)
            ->renameFiles($request->input('root'), $request->input('files'));

        Activity::event('server:file.rename')
            ->property('directory', $request->input('root'))
            ->property('files', $request->input('files'))
            ->log();

        return new JsonResponse([], Response::HTTP_NO_CONTENT);
    }

    /**
     * Copies a file on the server.
     *
     * @throws DaemonConnectionException
     */
    public function copy(CopyFileRequest $request, Server $server): JsonResponse
    {
        $this->fileRepository
            ->setServer($server)
            ->copyFile($request->input('location'));

        Activity::event('server:file.copy')->property('file', $request->input('location'))->log();

        return new JsonResponse([], Response::HTTP_NO_CONTENT);
    }

    /**
     * @throws DaemonConnectionException
     */
    public function compress(CompressFilesRequest $request, Server $server): array
    {
        $file = $this->fileRepository->setServer($server)->compressFiles(
            $request->input('root'),
            $request->input('files'),
            $request->input('format', $request->user()->archive_format)
        );

        Activity::event('server:file.compress')
            ->property('directory', $request->input('root'))
            ->property('files', $request->input('files'))
            ->log();

        return $this->fractal->item($file)
            ->transformWith($this->getTransformer(FileObjectTransformer::class))
            ->toArray();
    }

    /**
     * @throws DaemonConnectionException
     */
    public function decompress(DecompressFilesRequest $request, Server $server): JsonResponse
    {
        set_time_limit(300);

        $this->fileRepository->setServer($server)->decompressFile(
            $request->input('root'),
            $request->input('file')
        );

        Activity::event('server:file.decompress')
            ->property('directory', $request->input('root'))
            ->property('files', $request->input('file'))
            ->log();

        return new JsonResponse([], JsonResponse::HTTP_NO_CONTENT);
    }

    /**
     * Deletes files or folders for the server in the given root directory.
     *
     * @throws DaemonConnectionException
     */
    public function delete(DeleteFileRequest $request, Server $server, RecycleBinService $bin): JsonResponse
    {
        Cache::lock('recycle-bin:'.$server->id, 300)->block(5, function () use ($request, $server, $bin) {
            $paths = array_map(fn ($file) => $bin->path(($request->input('root') ?? '/').'/'.$file), $request->input('files'));
            foreach (array_unique($paths) as $path) {
                if ($request->boolean('permanent')) {
                    $this->fileRepository->setServer($server)->deleteFiles(dirname($path), [basename($path)]);
                } else {
                    $bin->recycle($server, $path);
                }
            }
        });

        Activity::event($request->boolean('permanent') ? 'server:file.delete' : 'server:file.recycle')
            ->property('directory', $request->input('root'))
            ->property('files', $request->input('files'))
            ->log();

        return new JsonResponse([], Response::HTTP_NO_CONTENT);
    }

    /**
     * Updates file permissions for file(s) in the given root directory.
     *
     * @throws DaemonConnectionException
     */
    public function chmod(ChmodFilesRequest $request, Server $server): JsonResponse
    {
        $this->fileRepository->setServer($server)->chmodFiles(
            $request->input('root'),
            $request->input('files')
        );

        return new JsonResponse([], Response::HTTP_NO_CONTENT);
    }

    /**
     * Requests that a file be downloaded from a remote location by Agent.
     *
     * @throws \Throwable
     */
    public function pull(PullFileRequest $request, Server $server): JsonResponse
    {
        $response = $this->fileRepository->setServer($server)->pull(
            $request->input('url'),
            $request->input('directory'),
            $request->safe(['filename', 'use_header', 'foreground'])
        );

        Activity::event('server:file.pull')
            ->property('directory', $request->input('directory'))
            ->property('url', $request->input('url'))
            ->log();

        return new JsonResponse(
            json_decode($response->getBody()->__toString(), true) ?? [],
            $response->getStatusCode()
        );
    }

    /**
     * Returns all remote file downloads currently being processed by Agent.
     *
     * @throws DaemonConnectionException
     */
    public function pulls(ListFileDownloadsRequest $request, Server $server): JsonResponse
    {
        $response = $this->fileRepository->setServer($server)->getPulls();

        return new JsonResponse(
            json_decode($response->getBody()->__toString(), true) ?? [],
            $response->getStatusCode()
        );
    }
}

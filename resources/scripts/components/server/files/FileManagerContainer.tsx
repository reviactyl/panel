import { isRecyclePath } from './recyclePaths';
import RecycleBin, { RecycleBinRow } from './RecycleBin';
import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { httpErrorToHuman } from '@/api/http';
import Spinner from '@/reviactyl/elements/Spinner';
import FileObjectRow from '@/components/server/files/FileObjectRow';
import FileManagerBreadcrumbs from '@/components/server/files/FileManagerBreadcrumbs';
import loadDirectory, { FileObject } from '@/api/server/files/loadDirectory';
import NewDirectoryButton from '@/components/server/files/NewDirectoryButton';
import UrlDownloadButton from '@/components/server/files/UrlDownloadButton';
import { useLocation, useNavigate } from 'react-router-dom';
import Can from '@/reviactyl/elements/Can';
import { ServerError } from '@/reviactyl/elements/ScreenBlock';
import { ServerContext } from '@/state/server';
import useFileManagerSwr from '@/plugins/useFileManagerSwr';
import FileManagerStatus from '@/components/server/files/FileManagerStatus';
import MassActionsBar from '@/components/server/files/MassActionsBar';
import UploadButton from '@/components/server/files/UploadButton';
import ServerContentBlock from '@/reviactyl/elements/ServerContentBlock';
import { useStoreActions, useStoreState } from '@/state/hooks';
import ErrorBoundary from '@/reviactyl/elements/ErrorBoundary';
import { FileActionCheckbox } from '@/components/server/files/SelectFileCheckbox';
import { hashToPath } from '@/helpers';
import style from './style.module.css';
import { SearchIcon, FolderOpenIcon } from '@heroicons/react/solid';
import Card from '@/reviactyl/ui/Card';
import { useTranslation } from 'react-i18next';
import { ImageViewerModal, VideoViewerModal } from '@/components/server/files/mediaViewers';
import { isVideoFile } from '@/api/server/files/isVideoFile';
import getFileDownloadUrl from '@/api/server/files/getFileDownloadUrl';
import { join } from 'pathe';
import RecursiveFileRow, { SearchResult } from '@/components/server/files/RecursiveFileRow';
import Tooltip from '@/reviactyl/elements/tooltip/Tooltip';
import { ExtensionSlot } from '@/extensions/ExtensionSlot';
import Input from '@/reviactyl/elements/Input';
import { FaFileCirclePlus } from 'react-icons/fa6';
import FileSortIcon from './FileSortIcon';
import { Button } from '@/reviactyl/components/button';
import { sortFiles, SortDirection, SortType } from '@/components/server/files/sortFiles';
import useFlash from '@/plugins/useFlash';

export default () => {
    const { t } = useTranslation(['server/files', 'strings', 'server/recycle']);
    const grid = useStoreState((state) => state.designify.data?.fileLayout === 'grid');
    const id = ServerContext.useStoreState((state) => state.server.data!.id);
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const { hash } = useLocation();
    const navigate = useNavigate();
    const { data: files, error, mutate } = useFileManagerSwr();
    const directory = ServerContext.useStoreState((state) => state.files.directory);
    const clearFlashes = useStoreActions((actions) => actions.flashes.clearFlashes);
    const { clearAndAddHttpError } = useFlash();
    const setDirectory = ServerContext.useStoreActions((actions) => actions.files.setDirectory);

    const setSelectedFiles = ServerContext.useStoreActions((actions) => actions.files.setSelectedFiles);
    const selectedFiles = ServerContext.useStoreState((state) => state.files.selectedFiles);

    // Media viewer state
    const [imageViewerVisible, setImageViewerVisible] = useState(false);
    const [selectedImage, setSelectedImage] = useState<{ url: string; name: string } | null>(null);
    const [videoViewerVisible, setVideoViewerVisible] = useState(false);
    const [selectedVideo, setSelectedVideo] = useState<{ url: string; name: string; mimetype: string } | null>(null);

    const [sortType, setSortType] = useState<SortType>('size');
    const [sortDirection, setSortDirection] = useState<SortDirection>('asc');

    const [inputValue, setInputValue] = useState('');
    const [searchExpanded, setSearchExpanded] = useState(false);
    const [query, setQuery] = useState('');
    const [recursiveResults, setRecursiveResults] = useState<SearchResult[]>([]);
    const [isSearching, setIsSearching] = useState(false);
    const [searchIncomplete, setSearchIncomplete] = useState(false);
    const [searchTruncated, setSearchTruncated] = useState(false);
    const searchGenRef = useRef(0);
    const searchInputRef = useRef<HTMLInputElement>(null);
    const isSearchExpanded = searchExpanded || !!inputValue;

    useEffect(() => {
        clearFlashes('files');
        setSelectedFiles([]);
        setDirectory(hashToPath(hash));
        setInputValue('');
        setSearchExpanded(false);
    }, [hash]);

    useEffect(() => {
        mutate();
    }, [directory]);

    useEffect(() => {
        const timer = setTimeout(() => setQuery(inputValue), 300);
        return () => clearTimeout(timer);
    }, [inputValue]);

    useEffect(() => {
        if (isSearchExpanded) {
            searchInputRef.current?.focus();
        }
    }, [isSearchExpanded]);

    useEffect(() => {
        const gen = ++searchGenRef.current;
        const controller = new AbortController();
        setSearchIncomplete(false);
        setSearchTruncated(false);

        if (!query) {
            setRecursiveResults([]);
            setIsSearching(false);
            return;
        }

        setIsSearching(true);
        setRecursiveResults([]);

        (async () => {
            const matches: SearchResult[] = [];
            const queue: string[] = ['/'];
            const seen = new Set<string>(['/']);
            const MAX_FILES = 250;
            const CONCURRENCY = 3;

            while (
                queue.length > 0 &&
                !controller.signal.aborted &&
                gen === searchGenRef.current &&
                matches.length <= MAX_FILES
            ) {
                const batch = queue.splice(0, CONCURRENCY);
                const settled = await Promise.allSettled(
                    batch.map((dir) =>
                        loadDirectory(uuid, dir, controller.signal).then((dirFiles) => ({ dir, dirFiles })),
                    ),
                );

                if (gen !== searchGenRef.current) break;

                for (const result of settled) {
                    if (result.status !== 'fulfilled') {
                        setSearchIncomplete(true);
                        continue;
                    }
                    const { dir, dirFiles } = result.value;
                    for (const f of dirFiles ?? []) {
                        const fp = `${dir === '/' ? '' : dir}/${f.name}`.replace(/\/+/g, '/');
                        if (!f.isFile && !f.isSymlink && !seen.has(fp)) {
                            seen.add(fp);
                            queue.push(fp);
                        }
                        if (f.name.toLowerCase().includes(query.toLowerCase())) {
                            if (matches.length <= MAX_FILES) matches.push({ ...f, fullPath: fp, key: fp });
                        }
                    }
                }

                if (gen === searchGenRef.current) {
                    setRecursiveResults(matches.slice(0, MAX_FILES));
                    setSearchTruncated(matches.length > MAX_FILES);
                }
            }

            if (gen === searchGenRef.current) setIsSearching(false);
        })().catch(() => {
            if (gen === searchGenRef.current) {
                setSearchIncomplete(true);
                setIsSearching(false);
            }
        });
        return () => {
            controller.abort();
            ++searchGenRef.current;
        };
    }, [query, uuid]);

    const visibleFiles = useMemo(
        () => (query ? [] : sortFiles(files ?? [], sortType, sortDirection).slice(0, 250)),
        [files, query, sortType, sortDirection],
    );

    useEffect(() => {
        const visibleNames = new Set(visibleFiles.map((file) => file.name));
        const selection = selectedFiles.filter((name) => visibleNames.has(name));
        if (selection.length !== selectedFiles.length) setSelectedFiles(selection);
    }, [visibleFiles, selectedFiles, setSelectedFiles]);

    const onSelectAllClick = (e: React.ChangeEvent<HTMLInputElement>) => {
        setSelectedFiles(e.currentTarget.checked ? visibleFiles.map((file) => file.name) : []);
    };

    const handlePreviewClick = useCallback(
        (file: FileObject, filePath = join(directory, file.name)) => {
            getFileDownloadUrl(uuid, filePath)
                .then((url) => {
                    if (isVideoFile(file)) {
                        setSelectedVideo({ url, name: file.name, mimetype: file.mimetype });
                        setVideoViewerVisible(true);
                    } else {
                        setSelectedImage({ url, name: file.name });
                        setImageViewerVisible(true);
                    }
                })
                .catch((error) => {
                    console.error('Failed to get media URL:', error);
                    clearAndAddHttpError({ key: 'files', error });
                });
        },
        [clearAndAddHttpError, directory, uuid],
    );

    const handleImageViewerClose = () => {
        setImageViewerVisible(false);
        setSelectedImage(null);
    };

    const handleVideoViewerClose = () => {
        setVideoViewerVisible(false);
        setSelectedVideo(null);
    };

    if (isRecyclePath(hashToPath(hash)))
        return (
            <ServerContentBlock title={t('title')} showFlashKey='files'>
                <RecycleBin />
            </ServerContentBlock>
        );

    if (error) {
        return <ServerError message={httpErrorToHuman(error)} onRetry={() => mutate()} />;
    }

    return (
        <ServerContentBlock title={t('title')} showFlashKey={'files'}>
            <ExtensionSlot name={`server:files:above`} />
            <ErrorBoundary>
                <Card className={'flex flex-col mb-1 mt-2 rounded-b-none! px-2! py-3!'}>
                    <div className='flex flex-wrap md:flex-nowrap items-center gap-2'>
                        <Can action={'file.create'}>
                            <div className={style.manager_actions}>
                                <ExtensionSlot name={`server:files:actions:start`} />
                                <FileManagerStatus />
                                <UrlDownloadButton />
                                <NewDirectoryButton />
                                <UploadButton />
                                <Tooltip content={t('new-file')}>
                                    <Button.Text
                                        onClick={() => navigate(`/server/${id}/files/new${hash}`)}
                                        aria-label={t('new-file')}
                                    >
                                        <FaFileCirclePlus className='h-5 w-5' />
                                    </Button.Text>
                                </Tooltip>
                                <ExtensionSlot name={`server:files:actions:end`} />
                            </div>
                        </Can>
                        {selectedFiles.length > 0 && <MassActionsBar />}
                        <div className='order-2 md:order-0 md:ms-auto flex items-center gap-1 w-full md:w-auto'>
                            <Input
                                ref={searchInputRef}
                                type='text'
                                placeholder={t('search.placeholder')}
                                aria-label={t('search.placeholder')}
                                value={inputValue}
                                onChange={(e) => setInputValue(e.target.value)}
                                onBlur={() => {
                                    if (!inputValue) setSearchExpanded(false);
                                }}
                                onKeyDown={(e) => {
                                    if (e.key === 'Escape') {
                                        if (inputValue) {
                                            setInputValue('');
                                        } else {
                                            setSearchExpanded(false);
                                        }
                                    }
                                }}
                            />
                        </div>
                    </div>
                    <div className='flex flex-wrap md:flex-nowrap items-center gap-2 mt-2'>
                        <div className='order-3 w-full min-w-0 md:order-0 md:flex-1 md:w-auto bg-gray-800 rounded-ui py-2'>
                            <FileManagerBreadcrumbs
                                renderLeft={
                                    <FileActionCheckbox
                                        type={'checkbox'}
                                        className='mx-4 block'
                                        aria-label={t('strings:select_all')}
                                        checked={
                                            visibleFiles.length > 0 &&
                                            visibleFiles.every((file) => selectedFiles.includes(file.name))
                                        }
                                        disabled={!visibleFiles.length}
                                        onChange={onSelectAllClick}
                                    />
                                }
                            />
                        </div>
                    </div>
                </Card>
                {!grid && !query && (
                    <Card className={'items-center mb-1 rounded-none! px-2! py-2! bg-gray-800! hidden md:block'}>
                        <div className='order-4 md:order-0 flex items-center gap-1'>
                            <div className='flex-1 ms-13.75'>
                                <button
                                    onClick={() => {
                                        if (sortType === 'name') {
                                            setSortDirection(sortDirection === 'asc' ? 'desc' : 'asc');
                                        } else {
                                            setSortType('name');
                                            setSortDirection('asc');
                                        }
                                    }}
                                    className={'flex items-center gap-x-1 text-sm text-gray-300'}
                                >
                                    <span className='text-xs font-semibold'>{t('name')}</span>
                                    <FileSortIcon
                                        column='name'
                                        direction={sortType === 'name' ? sortDirection : 'asc'}
                                    />
                                </button>
                            </div>
                            <div className='w-1/6 justify-end flex'>
                                <button
                                    onClick={() => {
                                        if (sortType === 'size') {
                                            setSortDirection(sortDirection === 'asc' ? 'desc' : 'asc');
                                        } else {
                                            setSortType('size');
                                            setSortDirection('asc');
                                        }
                                    }}
                                    className={'flex items-center gap-x-1 text-sm text-gray-300'}
                                >
                                    <span className='text-xs font-semibold'>{t('size')}</span>
                                    <FileSortIcon
                                        column='size'
                                        direction={sortType === 'size' ? sortDirection : 'asc'}
                                    />
                                </button>
                            </div>
                            <div className='w-1/5 me-20 justify-end flex'>
                                <button
                                    onClick={() => {
                                        if (sortType === 'date') {
                                            setSortDirection(sortDirection === 'asc' ? 'desc' : 'asc');
                                        } else {
                                            setSortType('date');
                                            setSortDirection('asc');
                                        }
                                    }}
                                    className={'flex items-center gap-x-1 text-sm text-gray-300'}
                                >
                                    <span className='text-xs font-semibold'>{t('date')}</span>
                                    <FileSortIcon
                                        column='date'
                                        direction={sortType === 'date' ? sortDirection : 'asc'}
                                    />
                                </button>
                            </div>
                        </div>
                    </Card>
                )}
            </ErrorBoundary>
            {!files ? (
                <Spinner size={'large'} centered className='panel-route-loading' />
            ) : (
                <Card className='rounded-t-none! p-3!'>
                    {query && searchIncomplete && (
                        <p role='status' className='mb-2 rounded bg-yellow-400 p-3 text-sm text-yellow-900'>
                            {t('search.incomplete')}
                        </p>
                    )}
                    {query && searchTruncated && (
                        <div role='status' className='mb-2 rounded bg-yellow-400 p-3 text-sm text-yellow-900'>
                            <p>{t('search.truncated')}</p>
                            <button
                                type='button'
                                className='mt-2 underline underline-offset-2 focus-visible:outline-2 focus-visible:outline-offset-2'
                                onClick={() => {
                                    searchInputRef.current?.focus();
                                    searchInputRef.current?.select();
                                }}
                            >
                                {t('search.refine')}
                            </button>
                        </div>
                    )}
                    {query ? (
                        isSearching && recursiveResults.length === 0 ? (
                            <Spinner size={'base'} centered />
                        ) : recursiveResults.length === 0 ? (
                            searchIncomplete ? null : (
                                <div className={'flex flex-col items-center justify-center py-10 text-muted'}>
                                    <SearchIcon className={'w-10 h-10 mb-2 opacity-40'} />
                                    <p className={'text-sm'}>{t('no-results')}</p>
                                </div>
                            )
                        ) : (
                            <div>
                                {isSearching && <p className='mb-2 text-center text-xs text-muted'>{t('searching')}</p>}
                                {recursiveResults.map((file) => (
                                    <RecursiveFileRow
                                        key={file.fullPath}
                                        file={file}
                                        serverId={id}
                                        onMediaClick={handlePreviewClick}
                                        onNavigate={() => {
                                            setInputValue('');
                                            setQuery('');
                                            setSearchExpanded(false);
                                        }}
                                    />
                                ))}
                            </div>
                        )
                    ) : !files.length && directory !== '/' ? (
                        <div className={'flex flex-col items-center justify-center py-10 text-muted'}>
                            <FolderOpenIcon className={'w-12 h-12 mb-2 opacity-40'} />
                            <p className={'text-sm'}>{t('empty')}</p>
                        </div>
                    ) : (
                        <div>
                            {files.length > 250 && (
                                <div className='mb-px rounded bg-yellow-400 p-3'>
                                    <p className='text-center text-sm text-yellow-900'>{t('too-large')}</p>
                                </div>
                            )}
                            <div className={grid ? style.file_grid : undefined}>
                                {directory === '/' && (
                                    <Can action='file.read'>
                                        <RecycleBinRow
                                            grid={grid}
                                            files={files}
                                            onOpen={() => navigate(`/server/${id}/files#/.recycle-bin`)}
                                        />
                                    </Can>
                                )}
                                {visibleFiles.map((file) => (
                                    <FileObjectRow
                                        key={file.key}
                                        file={file}
                                        grid={grid}
                                        onMediaClick={handlePreviewClick}
                                    />
                                ))}
                            </div>
                        </div>
                    )}
                </Card>
            )}
            {selectedImage && (
                <ImageViewerModal
                    visible={imageViewerVisible}
                    onDismissed={handleImageViewerClose}
                    imageUrl={selectedImage.url}
                    imageName={selectedImage.name}
                    appear
                />
            )}
            {selectedVideo && (
                <VideoViewerModal
                    visible={videoViewerVisible}
                    onDismissed={handleVideoViewerClose}
                    videoUrl={selectedVideo.url}
                    videoName={selectedVideo.name}
                    videoMimeType={selectedVideo.mimetype}
                    appear
                />
            )}
            <ExtensionSlot name={`server:files:below`} />
        </ServerContentBlock>
    );
};

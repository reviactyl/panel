import { useEffect, useState } from 'react';
import { ServerContext } from '@/state/server';
import { Form, Formik, FormikHelpers } from 'formik';
import Field from '@/reviactyl/elements/Field';
import { object, string } from 'yup';
import pullFile from '@/api/server/files/pullFile';
import getFileDownloads from '@/api/server/files/getFileDownloads';
import { Button } from '@/reviactyl/components/button/index';
import { useFlashKey } from '@/plugins/useFlash';
import { WithClassname } from '@/components/types';
import FlashMessageRender from '@/components/FlashMessageRender';
import { Dialog } from '@/reviactyl/elements/dialog';
import { useTranslation } from 'react-i18next';
import useFileManagerSwr from '@/plugins/useFileManagerSwr';
import Tooltip from '@/reviactyl/elements/tooltip/Tooltip';
import { FaCloudArrowUp } from 'react-icons/fa6';

interface Values {
    url: string;
}

const urlSchema = object().shape({
    url: string()
        .required('A URL is required.')
        .test('https-only', 'Only HTTPS URLs are allowed.', (value) => {
            if (!value) return false;
            try {
                return new URL(value).protocol === 'https:';
            } catch {
                return false;
            }
        })
        .test('no-command-injection', 'The URL contains invalid characters (no shell commands).', (value) => {
            if (!value) return false;
            return !/(\$\(|\$\{|`[^`]*`)/.test(value);
        })
        .url('Please enter a valid URL.'),
});

const svgProps = { cx: 16, cy: 16, r: 14, strokeWidth: 3, fill: 'none', stroke: 'currentColor' };
const DownloadSpinner = ({ className }: { className?: string }) => (
    <svg viewBox={'0 0 32 32'} className={className}>
        <circle {...svgProps} className={'opacity-25'} />
        <circle
            {...svgProps}
            strokeDasharray={28 * Math.PI}
            strokeLinecap={'round'}
            style={{ strokeDashoffset: 28 * Math.PI * 0.25 }}
            className={'origin-[50%_50%] animate-spin'}
        />
    </svg>
);

const extractFilename = (url: string): string | null => {
    try {
        const parts = new URL(url).pathname.split('/').filter(Boolean);
        return parts[parts.length - 1] || null;
    } catch {
        return null;
    }
};

const UrlDownloadButton = ({ className, uuid }: WithClassname & { uuid: string }) => {
    const { t } = useTranslation('server/files');
    const [open, setOpen] = useState(false);
    const [activeDownloads, setActiveDownloads] = useState<{ identifier: string; filename: string | null }[]>([]);
    const [discovered, setDiscovered] = useState(false);

    const directory = ServerContext.useStoreState((state) => state.files.directory);
    const { mutate } = useFileManagerSwr();
    const { clearAndAddHttpError, clearFlashes } = useFlashKey('files:url-download-modal');

    useEffect(() => {
        if (discovered && activeDownloads.length === 0) return;

        let active = true;
        let poll: ReturnType<typeof setTimeout>;
        const checkDownload = async () => {
            try {
                const downloads = await getFileDownloads(uuid);
                if (!active) return;
                const completed = activeDownloads.filter(
                    ({ identifier }) => !downloads.some((download) => download.identifier === identifier),
                );
                if (completed.length > 0) await mutate();
                if (!active) return;
                setDiscovered(true);
                setActiveDownloads(
                    downloads.map(({ identifier }) => ({
                        identifier,
                        filename:
                            activeDownloads.find((download) => download.identifier === identifier)?.filename ?? null,
                    })),
                );
            } catch {
                if (active) poll = setTimeout(checkDownload, 2000);
            }
        };
        if (!discovered && activeDownloads.length === 0) void checkDownload();
        else poll = setTimeout(checkDownload, 2000);

        return () => {
            active = false;
            clearTimeout(poll);
        };
    }, [activeDownloads, discovered, uuid]);

    const submit = ({ url }: Values, { setSubmitting }: FormikHelpers<Values>) => {
        clearFlashes();
        const filename = extractFilename(url.trim());
        pullFile(uuid, url.trim(), directory)
            .then((identifier) => {
                setOpen(false);
                setActiveDownloads((current) => [
                    ...current.filter((download) => download.identifier !== identifier),
                    { identifier, filename },
                ]);
            })
            .catch((error) => {
                setSubmitting(false);
                clearAndAddHttpError(error);
            });
    };

    return (
        <>
            {activeDownloads.map(({ identifier, filename }) => (
                <Tooltip key={identifier} content={`Downloading${filename ? ` ${filename}` : ''}...`}>
                    <button
                        className={
                            className ||
                            'relative flex items-center justify-center w-10 h-10 rounded-ui bg-gray-900 border border-gray-800 text-gray-300'
                        }
                    >
                        <DownloadSpinner className={'w-8 h-8'} />
                        <FaCloudArrowUp className={'h-3 absolute mx-auto animate-pulse'} />
                    </button>
                </Tooltip>
            ))}
            <Dialog open={open} onClose={() => setOpen(false)} title={t('url-download.button')}>
                <FlashMessageRender byKey={'files:url-download-modal'} />
                <Formik
                    onSubmit={submit}
                    validationSchema={urlSchema}
                    validateOnChange={false}
                    validateOnBlur={false}
                    initialValues={{ url: '' }}
                >
                    {({ submitForm, isSubmitting }) => (
                        <>
                            <Form className='m-0'>
                                <p className={'mb-3 text-sm text-gray-400'}>{t('url-download.url-description')}</p>
                                <Field
                                    autoFocus
                                    id={'url'}
                                    name={'url'}
                                    label={t('url-download.url-label')}
                                    placeholder={'https://example.com/file.txt'}
                                />
                            </Form>
                            <Dialog.Footer>
                                <Button.Text className={'w-full sm:w-auto'} onClick={() => setOpen(false)}>
                                    {t('url-download.cancel')}
                                </Button.Text>
                                <Button className={'w-full sm:w-auto'} onClick={submitForm} disabled={isSubmitting}>
                                    {t('url-download.download')}
                                </Button>
                            </Dialog.Footer>
                        </>
                    )}
                </Formik>
            </Dialog>
            <Tooltip content={t('url-download.button')}>
                <Button.Text onClick={() => setOpen(true)} className={className} aria-label={t('url-download.button')}>
                    <FaCloudArrowUp className='h-5 w-5' />
                </Button.Text>
            </Tooltip>
        </>
    );
};

export default (props: WithClassname & { compact?: boolean }) => {
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);

    return <UrlDownloadButton key={uuid} uuid={uuid} {...props} />;
};

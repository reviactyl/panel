import React, { useEffect } from 'react';
import classNames from 'classnames';
import ContentContainer from '@/reviactyl/elements/ContentContainer';
import { motion } from 'framer-motion';
import FlashMessageRender from '@/components/FlashMessageRender';
import Footer from '@/reviactyl/ui/Footer';

export interface PageContentBlockProps {
    title?: string;
    inset?: boolean;
    animate?: boolean;
    className?: string;
    showFlashKey?: string;
    children?: React.ReactNode;
}

const PageContentBlock = ({
    title,
    inset = false,
    animate = false,
    showFlashKey,
    className,
    children,
}: PageContentBlockProps) => {
    useEffect(() => {
        const initial = document.getElementById('initial-page');
        if (initial && !initial.hidden) {
            // Let the initial SWR reads settle and preserve a link the user is already pressing.
            const handoff = () => {
                if (!initial.isConnected) return;
                if (initial.querySelector('a:active')) {
                    requestAnimationFrame(handoff);
                    return;
                }
                const focused = initial.contains(document.activeElement)
                    ? document.activeElement?.getAttribute('href')
                    : null;
                initial.remove();
                if (focused) {
                    const link = Array.from(document.querySelectorAll<HTMLAnchorElement>('#app a')).find(
                        (anchor) => anchor.getAttribute('href') === focused,
                    );
                    link?.focus({ preventScroll: true });
                }
            };
            requestAnimationFrame(() => requestAnimationFrame(handoff));
        }
        if (title) {
            document.title = title;
        }
    }, [title]);

    const insetClass = inset ? 'mx-auto! my-2! w-[calc(100%-1rem)]' : undefined;

    return (
        <motion.div
            initial={animate ? { opacity: 0 } : false}
            animate={{ opacity: 1 }}
            transition={{ duration: 0.15, ease: 'easeIn' }}
        >
            <ContentContainer className={classNames(insetClass, className)}>
                {showFlashKey && <FlashMessageRender byKey={showFlashKey} className='mb-4' />}
                {children}
            </ContentContainer>
            <ContentContainer className={classNames(insetClass, 'mb-4')}>
                <Footer />
            </ContentContainer>
        </motion.div>
    );
};

export default PageContentBlock;

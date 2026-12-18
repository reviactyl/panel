import { forwardRef } from 'react';
import { Link, type LinkProps } from 'react-router-dom';
import { prepareServerPage } from '@/routers/pageData';
import preloadServerConsole from '@/routers/preloadServerConsole';
import { transitionOnLinkClick } from '@/routers/navigation';

const ServerLink = forwardRef<HTMLAnchorElement, Pick<LinkProps, 'to' | 'className' | 'children'>>(
    function ServerLink(props, ref) {
        return (
            <Link
                {...props}
                ref={ref}
                onClick={transitionOnLinkClick}
                onMouseDown={prepareServerPage}
                onPointerEnter={preloadServerConsole}
                onFocus={preloadServerConsole}
                onTouchStart={preloadServerConsole}
            />
        );
    },
);

export default ServerLink;

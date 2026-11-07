import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { useEffect, useId, useRef, useState } from "react";

export default function InfoIcon(props) {
    const {
        icon,
        title,
        withBubble,
        onClick,
        delay,
        reverse,
        size,
        style,
        className,
        ariaLabel,
    } = props;

    const [tooltipOpen, setTooltipOpen] = useState(false);
    const closeTimer = useRef(null);
    const tooltipId = useId();
    const hasTooltip = typeof title === 'string' && title.trim() !== '';
    const interactive = Boolean(onClick || hasTooltip);

    const clearCloseTimer = () => {
        if (closeTimer.current) {
            window.clearTimeout(closeTimer.current);
            closeTimer.current = null;
        }
    };

    const showTooltip = (autoClose = false) => {
        if (!hasTooltip) {
            return;
        }
        clearCloseTimer();
        setTooltipOpen(true);
        if (autoClose) {
            closeTimer.current = window.setTimeout(() => {
                setTooltipOpen(false);
                closeTimer.current = null;
            }, delay ?? 5000);
        }
    };

    const hideTooltip = () => {
        clearCloseTimer();
        setTooltipOpen(false);
    };

    const activate = (event) => {
        if (onClick) {
            hideTooltip();
            onClick(event);
            if (withBubble) {
                showTooltip(true);
            }
            return;
        }
        showTooltip(true);
    };

    useEffect(() => () => {
        if (closeTimer.current) {
            window.clearTimeout(closeTimer.current);
        }
    }, []);

    return <span
        className={`rsosesu-info-icon${reverse ? ' rsosesu-info-icon--reverse' : ''}`}
        role={interactive ? 'button' : undefined}
        tabIndex={interactive ? 0 : undefined}
        aria-label={ariaLabel || (interactive ? title : undefined)}
        aria-describedby={tooltipOpen ? tooltipId : undefined}
        onMouseEnter={() => showTooltip(false)}
        onMouseLeave={hideTooltip}
        onFocus={() => showTooltip(false)}
        onBlur={hideTooltip}
        onClick={activate}
        onKeyDown={(event) => {
            if (event.key === 'Escape') {
                hideTooltip();
            }
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                activate(event);
            }
        }}
    >
        <FontAwesomeIcon
            className={className}
            style={style}
            icon={icon}
            size={size}
            aria-hidden="true"
        />
        {hasTooltip && tooltipOpen &&
            <span id={tooltipId} role="tooltip" className="info-bubble react">{title}</span>
        }
    </span>;
}


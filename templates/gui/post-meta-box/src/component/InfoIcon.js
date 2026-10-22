import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { Fragment, useState } from "react";


export default function InfoIcon(props) {

    const { icon, title, withBubble, onClick, delay,reverse } = props

    const [mountBubble, setMountBubble] = useState(false)

    
    return <Fragment>
        <FontAwesomeIcon icon={icon} title={title} onClick={(event) => {
            if (onClick) {
                onClick(event)
            }
            if (withBubble) {
                setMountBubble(!mountBubble)
                setTimeout(() => {
                    setMountBubble(false)
                }, delay ?? 5000)
            }
        }} />
        {' '}
        {withBubble && mountBubble &&
            <span className="info-bubble bg-info react" style={reverse?{transform: 'translate(-120%)'}:{}} >{title}</span>
        }

    </Fragment>
}


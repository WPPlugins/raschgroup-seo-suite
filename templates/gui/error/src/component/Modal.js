import { faClose } from "@fortawesome/free-solid-svg-icons"
import InfoIcon from "./InfoIcon"



export default function Modal(props) {

    const { header, body,  onClose } = props


    return <div className="modal-container rsosesu-pages react shadow" style={{width:'80vw',height:'70vh',maxHeight:'100%'}}>
        <div className="modal-header">
            <div className="header-content" >
                {header}
            </div>
   
            <span className="modal-close-btn" > <InfoIcon icon={faClose} onClick={() => {
                onClose()
            }} /></span>

        </div>

        <div className="modal-body">
            {body}
        </div>
    </div>



}
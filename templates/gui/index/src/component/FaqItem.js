import { Fragment, useState } from "react";
import { useDispatch } from "react-redux";
import useVariable from '../hook/useVariable';


import { faCircleArrowDown, faExternalLink, faInfoCircle } from "@fortawesome/free-solid-svg-icons";
import parse from 'html-react-parser';
import { backdropActions } from "../store/backdrop-slice";
import InfoIcon from './InfoIcon';
import Modal from "./Modal";


export default function FaqItem(props){
    const { faq } = props

    const { variableValue } = useVariable()

    let q = variableValue(faq.q)
    let a = variableValue(faq.a)

    let link = variableValue(faq.link)

    let moreDetails = variableValue(faq.more_details)

    const [showContent, setShowContent] = useState(false)

    const [showModal, setShowModal] = useState(false)

    let dispatch = useDispatch()

    return <div className="shadow p-3 rounded card mt-3" >
        <div style={{ display: 'flex', justifyContent: 'space-between', cursor: 'pointer' }} className="mb-2" onClick={() => {
            setShowContent(!showContent)
        }} ><strong>{q}</strong>
            <InfoIcon icon={faCircleArrowDown} size='xl' />
        </div>

        {showContent &&

            <Fragment>
                <span style={{fontSize:15}} >
                    {a}

                </span>

                <div className="mt-2 rsosesu-faq-actions" >
                    {link &&

                        <a className="btn btn-secondary rsosesu-faq-action" href={link}>
                            <InfoIcon icon={faExternalLink} />
                            <span>Open related page</span>
                        </a>
                    }
                    {moreDetails &&
                        <button className="btn btn-secondary rsosesu-faq-action" type="button" onClick={() => {
                            setShowModal(true)
                            dispatch(backdropActions.toggleBackdrop())
                        }} >
                            <InfoIcon icon={faInfoCircle} />
                            <span>More details</span>
                        </button>
                    }

                </div>



                {moreDetails && showModal &&

                    <Modal body={<div>{parse(moreDetails)}</div>}
                        header={<strong>More Details</strong>}

                        onClose={() => {
                            setShowModal(false)
                            dispatch(backdropActions.toggleBackdrop())
                        }}

                    />
                }

            </Fragment>


        }

    </div>
}

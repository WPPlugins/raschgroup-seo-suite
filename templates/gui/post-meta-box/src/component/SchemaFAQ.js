import { faInfoCircle, faMinusCircle, faPlusCircle } from "@fortawesome/free-solid-svg-icons"
import { Fragment, useState } from "react"
import { useSelector } from "react-redux"
import useIsMobile from "../hook/useIsMobile"
import useVariable from "../hook/useVariable"
import InfoIcon from './InfoIcon'


export default function SchemaFAQ(props) {


    let metaData = useSelector((state) => state.metaData.metaData)

    const { variableValue } = useVariable()

    const [faq, setFaq] = useState(variableValue(metaData.faq_page, []))

    const { isMobile } = useIsMobile()

    const addSchemaFaq = (e) => {
        let update = faq.length !== 0 ? [...faq] : []

        setFaq(() => {
            update.push({})
            return update
        })

    }


    return <div className="tab-pane fade" id="nav-schema-faq" role="tabpanel" aria-labelledby="nav-schema-faq-tab">

        <div className="card shadow p-3  bg-white rounded">
            <div className="card-body">
                <table>
                    {isMobile &&
                        <tr>
                            <td className="schema-faq-container">

                                {faq.map((item, index) => {
                                    return <SchemaFaqAbstract key={index} index={index} faq={item} />
                                })}


                            </td>
                        </tr>
                    }
                    <tr>
                        <td>
                            <label>Add FAQ to Schema: <InfoIcon withBubble={true} icon={faInfoCircle} title="add faq to schema" /></label>
                            {" "}<button type="button" name="schema-add-abstract-btn" data-type="faq" className="btn btn-secondary" onClick={addSchemaFaq} >
                                <InfoIcon icon={faPlusCircle} className="no-bubble" />
                            </button>
                        </td>


                        {!isMobile &&
                            <td className="schema-faq-container">

                                {faq.map((item, index) => {
                                    return <SchemaFaqAbstract key={index} index={index} faq={item} />
                                })}


                            </td>
                        }
                    </tr>

                </table>

            </div>

        </div>

    </div>
}


const SchemaFaqAbstract = (props) => {
    const { faq, index } = props
    const [componentMount, setComponentMount] = useState(true)

    let question = faq.question
    let answer = faq.answer

const {isMobile}=useIsMobile()

    const removeSchemaFaq = (e) => {
        setComponentMount(false)

    }

    if (!componentMount) {
        return <Fragment></Fragment>
    }


    return <div className={`schema-faq-abstract mb-10 bg-maryam shadow ${!isMobile?'p-5':'p-2'} rounded`}>
        <div className="mb-10">

            <table>
                <tr>
                    <td><label>FAQ Question: </label></td>
                    <td colSpan={2} > <input name={`faq_page[${index}][question]`} type="text" placeholder="faq question" defaultValue={question} /></td>

                </tr>
                <tr>
                    <td><label>FAQ Answer: </label></td>
                    <td><textarea name={`faq_page[${index}][answer]`} placeholder="faq answer" defaultValue={answer} /></td>
                    {!isMobile &&
                        <td>
                        <button type="button" name="schema-remove-abstract-btn" data-type="faq_page" className="btn btn-secondary"
                            onClick={removeSchemaFaq} ><InfoIcon icon={faMinusCircle} className="no-bubble" />
                        </button>
                    </td>
                    }
                </tr>
                {isMobile && 
                <tr>
                <td>
                    <label>Remove FAQ: </label>
                </td>
                <td>
                        <button type="button" name="schema-remove-abstract-btn" data-type="faq_page" className="btn btn-secondary"
                            onClick={removeSchemaFaq} ><InfoIcon icon={faMinusCircle} className="no-bubble" />
                        </button>
                    </td>
                </tr>
                }
            </table>

        </div>

    </div>
}
import { faInfoCircle, faMinusCircle, faPlusCircle } from "@fortawesome/free-solid-svg-icons"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { Fragment, useState } from "react"
import { useSelector } from "react-redux"
import useIsMobile from "../hook/useIsMobile"
import useVariable from "../hook/useVariable"
import InfoIcon from './InfoIcon'



export default function SchemaHowTo(props) {

    let metaData = useSelector((state) => state.metaData.metaData)

    const { variableValue } = useVariable()

    const [howTo, setHowTo] = useState(variableValue(metaData.how_to, []))

    const { isMobile } = useIsMobile()

    const addSchemaHowTo = (e) => {
        let update = howTo.length !== 0 ? [...howTo] : []

        setHowTo(() => {
            update.push({})
            return update
        })

    }


    return <div className="tab-pane fade" id="nav-schema-howto" role="tabpanel" aria-labelledby="nav-schema-howto-tab">

        <div className="card shadow p-3  bg-white rounded">
            <div className="card-body">
                <table>
                    {isMobile &&
                        <tr>
                            <td className="schema-howto-container" >

                                {howTo.map((item, index) => {

                                    return <SchemaHowToAbstract key={index} index={index} howTo={item} />
                                })}


                            </td>
                        </tr>
                    }
                    <tr>
                        <td>
                            <label>Add HowTo to Schema: <InfoIcon withBubble={true} icon={faInfoCircle} title="add howto to schema" /></label>
                            {" "}<button type="button" name="schema-add-abstract-btn" data-type="howto" className="btn btn-secondary" onClick={addSchemaHowTo} >
                                <InfoIcon icon={faPlusCircle} className="no-bubble" />
                            </button>
                        </td>


                        {!isMobile &&
                            <td className="schema-howto-container" >

                                {howTo.map((item, index) => {

                                    return <SchemaHowToAbstract key={index} index={index} howTo={item} />
                                })}


                            </td>
                        }
                    </tr>

                </table>

            </div>

        </div>

    </div>
}


const SchemaHowToAbstract = (props) => {
    const { howTo, index } = props
    const [componentMount, setComponentMount] = useState(true)
    const { variableValue, variableMapping } = useVariable()
    let constants = useSelector((state) => state.constants.constants)
    const [supply, setSupply] = useState(variableValue(howTo.supply, []))
    const [tool, setTool] = useState(variableValue(howTo.tool, []))
    const [step, setStep] = useState(variableValue(howTo.step, [{}]))

    let SCHEMA_EVENT_CURRENCY = constants.SCHEMA_EVENT_CURRENCY


    let name = variableValue(howTo.name)
    let description = variableValue(howTo.description)
    let totalTime = variableValue(howTo.total_time)
    let estimatedCost = variableValue(howTo.estimated_cost)
    let selectedCurrency = variableValue(howTo.currency)
    let imageUrl = variableValue(howTo.image_url)

    const { isMobile } = useIsMobile()

    const removeSchemaHowTo = (e) => {
        setComponentMount(false)

    }

    let currencyOptions = []
    variableMapping(SCHEMA_EVENT_CURRENCY, (key) => {

        currencyOptions.push(<option key={key} value={key} >{SCHEMA_EVENT_CURRENCY[key]}{' / '}{key}</option>)
    })


    const addSchemaHowToTool = (e) => {
        let update = tool !== 0 ? [...tool] : []

        setTool(() => {
            update.push({})
            return update
        })

    }

    const addSchemaHowToStep = (e) => {
        let update = step !== 0 ? [...step] : []

        setStep(() => {
            update.push({})
            return update
        })

    }


    const addSchemaHowToSupply = (e) => {
        let update = supply !== 0 ? [...supply] : []

        setSupply(() => {
            update.push({})
            return update
        })

    }



    if (!componentMount) {
        return <Fragment></Fragment>
    }

    return <div className={`schema-howto-abstract mb-10 bg-maryam shadow ${!isMobile ? 'p-5' : 'p-2'} rounded`}  >
        <div className="mb-10">


            <table>
                <tr  >
                    <td><label>Name: </label></td>
                    <td><input name={`how_to[${index}][name]`} type="text" placeholder="name" defaultValue={name} /></td>
                    {!isMobile &&
                        <Fragment>
                            <td> <label>Description: </label></td>
                            <td> <textarea name={`how_to[${index}][description]`} placeholder="description" defaultValue={description} /></td>
                        </Fragment>
                    }
                </tr>
                {isMobile &&
                    <tr>
                        <td> <label>Description: </label></td>
                        <td> <textarea name={`how_to[${index}][description]`} placeholder="description" defaultValue={description} /></td>
                    </tr>
                }

                <tr  >
                    <td><label>TotalTime: </label></td>
                    <td><input name={`how_to[${index}][total_time]`} type="number" min={0} placeholder="total time" defaultValue={totalTime} /></td>

                    {!isMobile &&
                        <Fragment>
                            <td><label>EstimatedCost: </label></td>
                            <td><input name={`how_to[${index}][estimated_cost]`} type="number" placeholder="estimated cost" defaultValue={estimatedCost} />
                            </td>
                        </Fragment>
                    }

                </tr>
                {isMobile &&
                    <tr>
                        <td><label>EstimatedCost: </label></td>
                        <td><input name={`how_to[${index}][estimated_cost]`} type="number" placeholder="estimated cost" defaultValue={estimatedCost} />
                        </td>
                    </tr>
                }


                <tr  >
                    <td><label>ImageUrl: </label></td>
                    <td><input name={`how_to[${index}][image_url]`} type="text" placeholder="image url" defaultValue={imageUrl} /></td>
                    {!isMobile &&
                        <Fragment>
                            <td><label>Currency: </label></td>
                            <td>
                                <select name={`how_to[${index}][currency]`} defaultValue={selectedCurrency} >
                                    <option value="">
                                        Currency
                                    </option>

                                    {currencyOptions}
                                </select>
                            </td>
                        </Fragment>
                    }
                </tr>

                {isMobile &&
                    <tr>
                        <td><label>Currency: </label></td>
                        <td>
                            <select name={`how_to[${index}][currency]`} defaultValue={selectedCurrency} >
                                <option value="">
                                    Currency
                                </option>

                                {currencyOptions}
                            </select>
                        </td>
                    </tr>
                }

                {supply.map((item, key) => {
                    return <SchemaHowToSupply supplyIndex={key} index={index} supply={item} />
                })}
                <tr>
                    <td>
                        <label>Add Supply: <InfoIcon withBubble={true} icon={faInfoCircle} title="add supply to schema" /></label>

                    </td>
                    <td>
                        <button type="button" name="schema-add-abstract-btn" data-type="supply" className="btn btn-secondary" onClick={addSchemaHowToSupply} >
                            <InfoIcon icon={faPlusCircle} className="no-bubble" />
                        </button>
                    </td>
                </tr>

                {tool.map((item, key) => {
                    return <SchemaHowToTool toolIndex={key} index={index} tool={item} />
                })}
                <tr>
                    <td>
                        <label>Add Tool: <InfoIcon withBubble={true} icon={faInfoCircle} title="add tool to schema" /></label>
                    </td>
                    <td>
                        <button type="button" name="schema-add-abstract-btn" data-type="tool" className="btn btn-secondary" onClick={addSchemaHowToTool} >
                            <InfoIcon icon={faPlusCircle} className="no-bubble" />
                        </button>
                    </td>
                </tr>



                {step.map((item, key) => {
                    return <SchemaHowToStep stepIndex={key} index={index} step={item} />
                })}
                <tr>
                    <td>
                        <label>Add Step: <InfoIcon withBubble={true} icon={faInfoCircle} title="add step to schema" /></label>
                    </td>
                    <td>
                        <button type="button" name="schema-add-abstract-btn" data-type="step" className="btn btn-secondary" onClick={addSchemaHowToStep} >
                            <InfoIcon icon={faPlusCircle} className="no-bubble" />
                        </button>
                    </td>
                </tr>


                <tr>
                    <td>
                        <label>Remove HowTo: </label>
                    </td>
                    <td>
                        <button type="button" name="schema-remove-abstract-btn" data-type="howto" className="btn btn-secondary"
                            onClick={removeSchemaHowTo} ><FontAwesomeIcon icon={faMinusCircle} className="no-bubble" />
                        </button>
                    </td>
                </tr>
            </table>

        </div>

    </div>

}


const SchemaHowToSupply = (props) => {
    const { supplyIndex, index, supply } = props
    const [componentMount, setComponentMount] = useState(true)
    const { variableValue } = useVariable()

    const removeHowToSupply = () => {
        setComponentMount(false)
    }

    let content = variableValue(supply.content)
    const { isMobile } = useIsMobile()


    if (!componentMount) {
        return <Fragment></Fragment>
    }


    return <Fragment>
        <tr>
            <td><lable>Supply #{supplyIndex + 1}</lable></td>
            <td>
                <input name={`how_to[${index}][supply][${supplyIndex}][content]`} type="text" placeholder="supply content" defaultValue={content} />
            </td>
            {!isMobile &&
                <td>
                    <button type="button" name="schema-remove-abstract-btn" data-type="supply" className="btn btn-secondary"
                        onClick={removeHowToSupply} ><InfoIcon icon={faMinusCircle} className="no-bubble" />
                    </button>
                </td>
            }
        </tr>
        {isMobile &&
            <tr>
                <td><label>Remove supply: </label></td>
                <td>
                    <button type="button" name="schema-remove-abstract-btn" data-type="supply" className="btn btn-secondary"
                        onClick={removeHowToSupply} ><InfoIcon icon={faMinusCircle} className="no-bubble" />
                    </button>
                </td>
            </tr>
        }
    </Fragment>

}

const SchemaHowToTool = (props) => {
    const { toolIndex, index, tool } = props
    const [componentMount, setComponentMount] = useState(true)
    const { variableValue } = useVariable()

    const removeHowToTool = () => {
        setComponentMount(false)
    }

    let content = variableValue(tool.content)
    const { isMobile } = useIsMobile()

    if (!componentMount) {
        return <Fragment></Fragment>
    }


    return <Fragment>
        <tr>
            <td><label>Tool #{toolIndex + 1}</label></td>
            <td>
                <input name={`how_to[${index}][tool][${toolIndex}][content]`} type="text" placeholder="supply content" defaultValue={content} />
            </td>
            {!isMobile &&
                <td>
                    <button type="button" name="schema-remove-abstract-btn" data-type="tool" className="btn btn-secondary"
                        onClick={removeHowToTool} ><InfoIcon icon={faMinusCircle} className="no-bubble" />
                    </button>
                </td>
            }
        </tr>

        {isMobile &&
            <tr>
                <td>
                    <label>Remove tool: </label>
                </td>
                <td>
                    <button type="button" name="schema-remove-abstract-btn" data-type="tool" className="btn btn-secondary"
                        onClick={removeHowToTool} ><InfoIcon icon={faMinusCircle} className="no-bubble" />
                    </button>
                </td>
            </tr>

        }
    </Fragment>

}


const SchemaHowToStep = (props) => {
    const { stepIndex, index, step } = props
    const [componentMount, setComponentMount] = useState(true)
    const { variableValue } = useVariable()

    const removeHowToStep = () => {
        setComponentMount(false)
    }

    let instructions = variableValue(step.instructions)
    let imageUrl = variableValue(step.image_url)
    let name = variableValue(step.name)
    let url = variableValue(step.url)
    const { isMobile } = useIsMobile()

    if (!componentMount) {
        return <Fragment></Fragment>
    }
    return <Fragment>
        {!isMobile &&
            <Fragment>
                <tr>
                    <td><label>Step #{stepIndex + 1}</label></td>
                    <td>
                        <textarea name={`how_to[${index}][step][${stepIndex}][instructions]`} placeholder="instructions" defaultValue={instructions} />
                    </td>

                    <td><label>ImageUrl: </label></td>
                    <td>
                        <input name={`how_to[${index}][step][${stepIndex}][image_url]`} type="text" placeholder="image url" defaultValue={imageUrl} />
                    </td>


                </tr>

                <tr>

                    <td><label>Name: </label></td>
                    <td>
                        <input name={`how_to[${index}][step][${stepIndex}][name]`} type="text" placeholder="name" defaultValue={name} />
                    </td>
                    <td><label>Url: </label></td>
                    <td>
                        <input name={`how_to[${index}][step][${stepIndex}][url]`} type="text" placeholder="url" defaultValue={url} />
                    </td>

                    <td>
                       <button type="button" name="schema-remove-abstract-btn" data-type="step" className="btn btn-secondary"
                            onClick={removeHowToStep} ><InfoIcon icon={faMinusCircle} className="no-bubble" />
                        </button>
                    </td>


                </tr>
               
            </Fragment>


        }


        {isMobile &&
            <Fragment>
                <tr>
                    <td><label>Step #{stepIndex + 1}</label></td>
                    <td>
                        <textarea name={`how_to[${index}][step][${stepIndex}][instructions]`} placeholder="instructions" defaultValue={instructions} />
                    </td>
                </tr>

                <tr>
                    <td><label>ImageUrl: </label></td>
                    <td>
                        <input name={`how_to[${index}][step][${stepIndex}][image_url]`} type="text" placeholder="image url" defaultValue={imageUrl} />
                    </td>
                </tr>
                <tr>
                    <td><label>Name: </label></td>
                    <td>
                        <input name={`how_to[${index}][step][${stepIndex}][name]`} type="text" placeholder="name" defaultValue={name} />
                    </td>
                </tr>
                <tr>
                    <td><label>Url: </label></td>
                    <td>
                        <input name={`how_to[${index}][step][${stepIndex}][url]`} type="text" placeholder="url" defaultValue={url} />
                    </td>
                </tr>
                <tr>
                    <td>
                        <label>Remove step: </label>
                    </td>
                    <td>
                        <button type="button" name="schema-remove-abstract-btn" data-type="step" className="btn btn-secondary"
                            onClick={removeHowToStep} ><InfoIcon icon={faMinusCircle} className="no-bubble" />
                        </button>
                    </td>
                </tr>
            </Fragment>
        }
    </Fragment>
}

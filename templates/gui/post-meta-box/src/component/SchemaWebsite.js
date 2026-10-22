import { faInfoCircle, faMinusCircle, faPlusCircle } from "@fortawesome/free-solid-svg-icons"
import { Fragment, useState } from "react"
import { useSelector } from "react-redux"
import useIsMobile from "../hook/useIsMobile"
import useVariable from "../hook/useVariable"
import InfoIcon from "./InfoIcon"


export default function SchemaWebsite(props) {

    let metaData = useSelector((state) => state.metaData.metaData)

    const { variableValue } = useVariable()

    const [website, setWebsite] = useState(variableValue(metaData.website, []))

    const { isMobile } = useIsMobile()

    const addSchemaWebsite = (e) => {
        let update = website.length !== 0 ? [...website] : []

        setWebsite(() => {
            update.push({})
            return update
        })

    }




    return <div className="tab-pane fade" id="nav-schema-website" role="tabpanel" aria-labelledby="nav-schema-website-tab">

        <div className="card shadow p-3  bg-white rounded">
            <div className="card-body">
                <table>
                    {isMobile &&

                        <tr>
                            <td className="schema-faq-container">

                                {website.map((item, index) => {
                                    return <SchemaWebsiteAbstract key={index} index={index} website={item} />
                                })}


                            </td>
                        </tr>
                    }
                    <tr>
                        <td>
                            <label>Add Website to Schema: <InfoIcon withBubble={true} icon={faInfoCircle} title="add website to schema" /></label>
                            {" "}<button type="button" name="schema-add-abstract-btn" data-type="website" className="btn btn-secondary" onClick={addSchemaWebsite} >
                                <InfoIcon icon={faPlusCircle} className="no-bubble" />
                            </button>
                        </td>

                        {!isMobile &&
                            <td className="schema-faq-container">

                                {website.map((item, index) => {
                                    return <SchemaWebsiteAbstract key={index} index={index} website={item} />
                                })}


                            </td>
                        }

                    </tr>

                </table>

            </div>

        </div>

    </div>
}


const SchemaWebsiteAbstract = (props) => {
    const { index, website } = props

    const { variableValue } = useVariable()
    const [componentMount, setComponentMount] = useState(true)

    let name = variableValue(website.name)
    let url = variableValue(website.url)
    let internalSearchUrl = variableValue(website.internal_search_url)
    let searchQueryParameter = variableValue(website.search_query_parameter)

    const { isMobile } = useIsMobile()

    if (!componentMount) {
        return <Fragment></Fragment>
    }

    return <div className={`schema-website-abstract mb-10 bg-maryam shadow ${!isMobile ? 'p-5' : 'p-2'} rounded`}>
        <div className="mb-10">
            <table>
                <tr>
                    <td>
                        <label>Website Name: </label>
                    </td>
                    <td>
                        <input name={`website[${index}][name]`} type="text" placeholder="website name" defaultValue={name} />
                    </td>
                    {!isMobile &&
                        <Fragment>
                            <td>
                                <label>Url: </label>
                            </td>
                            <td>
                                <input name={`website[${index}][url]`} type="text" placeholder="website url" defaultValue={url} />
                            </td>
                        </Fragment>
                    }
                </tr>
                {isMobile &&
                    <tr>
                        <td>
                            <label>Url: </label>
                        </td>
                        <td>
                            <input name={`website[${index}][url]`} type="text" placeholder="website url" defaultValue={url} />
                        </td>
                    </tr>
                }

                <tr>
                    <td>
                        <label>InternalSiteSearchUrl:<br />(example:https://example.com/?q=) </label>
                    </td>
                    <td>
                        <input name={`website[${index}][internal_search_url]`} type="text" placeholder="internal site search url" defaultValue={internalSearchUrl} />
                    </td>
                    {!isMobile &&
                        <Fragment>
                            <td>
                                <label>SearchStringAfterQuery:<br />(Optional) </label>
                            </td>
                            <td>
                                <input name={`website[${index}][search_query_parameter]`} type="text" placeholder="search string after query" defaultValue={searchQueryParameter} />
                            </td>
                            <td>
                                <button type="button" name="schema-remove-abstract-btn" data-type="website" className="btn btn-secondary"
                                    onClick={() => {
                                        setComponentMount(false)
                                    }} ><InfoIcon icon={faMinusCircle} className="no-bubble" />
                                </button>
                            </td>
                        </Fragment>
                    }
                </tr>
                {isMobile &&
                    <Fragment>
                        <tr>
                            <td>
                                <label>SearchStringAfterQuery:<br />(Optional) </label>
                            </td>
                            <td>
                                <input name={`website[${index}][search_query_parameter]`} type="text" placeholder="search string after query" defaultValue={searchQueryParameter} />
                            </td>

                        </tr>
                        <tr>
                            <td>
                                <label>Remove website: </label>
                            </td>
                            <td>
                                <button type="button" name="schema-remove-abstract-btn" data-type="website" className="btn btn-secondary"
                                    onClick={() => {
                                        setComponentMount(false)
                                    }} ><InfoIcon icon={faMinusCircle} className="no-bubble" />
                                </button>
                            </td>
                        </tr>
                    </Fragment>
                }

            </table>
        </div>
    </div>
}
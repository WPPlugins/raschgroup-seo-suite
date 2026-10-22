import { faInfoCircle, faMinusCircle, faPlusCircle } from "@fortawesome/free-solid-svg-icons"

import { Fragment, useState } from "react"
import { useSelector } from "react-redux"


import useIsMobile from "../hook/useIsMobile"
import useVariable from "../hook/useVariable"
import InfoIcon from './InfoIcon'


export default function SchemaBreadCrumb(props) {

    let metaData = useSelector((state) => state.metaData.metaData)
    const { variableValue } = useVariable()

    const [breadcrumb, setBreadCrumb] = useState(variableValue(metaData.breadcrumb, []))

    const { isMobile } = useIsMobile()


    return <div className="tab-pane fade" id="nav-schema-breadcrumb" role="tabpanel" aria-labelledby="nav-schema-breadcrumb-tab">

        <div className="card shadow p-3  bg-white rounded">
            <div className="card-body ">
                <table  >
                    {isMobile &&
                        <tr>
                            <td className="schema-breadcrumb-container">

                                {breadcrumb.map((item, index) => {
                                    return <SchemaBreadCrumbAbstract key={index} index={index} breadcrumb={item} />
                                })}

                            </td>
                        </tr>
                    }
                    <tr>

                        <td>
                            <label>Add Breadcrumb to Schema: <InfoIcon withBubble={true} icon={faInfoCircle} title="add breadcrumb to schema" /></label>
                            {" "}<button type="button" name="schema-add-abstract-btn" data-type="breadcrumb" className="btn btn-secondary" onClick={() => {
                                let update = breadcrumb.length !== 0 ? [...breadcrumb] : []

                                setBreadCrumb(() => {
                                    update.push({})
                                    return update
                                })
                            }} >
                                <InfoIcon icon={faPlusCircle} className="no-bubble" />
                            </button>
                        </td>

                        {!isMobile &&
                            <td className="schema-breadcrumb-container">

                                {breadcrumb.map((item, index) => {
                                    return <SchemaBreadCrumbAbstract key={index} index={index} breadcrumb={item} />
                                })}

                            </td>
                        }
                    </tr>
                </table>

            </div>
        </div>
    </div>
}


const SchemaBreadCrumbAbstract = (props) => {

    const { index, breadcrumb } = props

    const { variableValue } = useVariable()
    let pageName = variableValue(breadcrumb.page_name)
    let pageUrl = variableValue(breadcrumb.page_url)

    const [componentMount, setComponentMount] = useState(true)

    const { isMobile } = useIsMobile()



    if (!componentMount) {
        return <Fragment></Fragment>
    }

    return <div className={`schema-breadcrumb-abstract mb-10 bg-maryam shadow ${!isMobile ? 'p-5' : 'p-2'} rounded`}  >
        <div className="mb-10">
            <table>
                <tr>
                    <td>
                        <label>PageName: </label>
                    </td>
                    <td>
                        <input name={`breadcrumb[${index}][page_name]`} type="text" placeholder="page name" defaultValue={pageName} />
                    </td>
                    {!isMobile &&
                        <Fragment>
                            <td>
                                <label>PageUrl: </label>
                            </td>
                            <td>
                                <input name={`breadcrumb[${index}][page_url]`} type="url" placeholder="page url" defaultValue={pageUrl} />
                            </td>
                            <td>
                                <button type="button" name="schema-remove-abstract-btn" data-type="breadcrumb" className="btn btn-secondary"
                                    onClick={() => {
                                        setComponentMount(false)
                                    }} >
                                    <InfoIcon icon={faMinusCircle} className="no-bubble" />
                                </button>
                            </td>
                        </Fragment>
                    }


                </tr>
                {isMobile &&
                    <Fragment>
                        <tr>
                            <td>
                                <label>PageUrl: </label>
                            </td>
                            <td>
                                <input name={`breadcrumb[${index}][page_url]`} type="url" placeholder="page url" defaultValue={pageUrl} />
                            </td>
                        </tr>

                        <tr>
                            <td>
                                <label>Remove Breadcrumb: </label>
                            </td>
                            <td>
                                <button type="button" name="schema-remove-abstract-btn" data-type="breadcrumb" className="btn btn-secondary"
                                    onClick={() => {
                                        setComponentMount(false)
                                    }} >
                                    <InfoIcon icon={faMinusCircle} className="no-bubble" />
                                </button>
                            </td>
                        </tr>
                    </Fragment>
                }
            </table>
        </div>
    </div>

}
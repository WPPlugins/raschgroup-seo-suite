import { faCheck, faCopy, faInfoCircle, faTriangleExclamation } from "@fortawesome/free-solid-svg-icons"
import { Fragment, useEffect, useReducer, useState } from "react"
import { useSelector } from "react-redux"
import useFetch from "../hook/useFetch"
import useIsMobile from "../hook/useIsMobile"
import useVariable from "../hook/useVariable"
import InfoIcon from "./InfoIcon"


const $ = window.jQuery;

export default function SchemaGenerally() {

    let settings = useSelector((state) => state.settings.settings) || {}
    let metaData = useSelector((state) => state.metaData.metaData) || {}
    let constants = useSelector((state) => state.constants.constants) || {}
    let seoData = useSelector((state) => state.seoData.seoData) || {}
    let postId = useSelector((state) => state.metaData.postId)
    let rsoRest = useSelector((state) => state.metaData.rsoRest)

    const { variableValue, variableMapping } = useVariable()

    let enableSchema = Boolean(settings.enable_schema)
    let schemaTypes = constants.SCHEMA_TYPES || {}
    let articleTypes = constants.SCHMEA_ARTICLE_TYPES || {}

    let authorTypes = constants.SCHEMA_AUTHOR_TYPES || {}
    let enableStructuredData = seoData.enable_structured_data_url || ''

    let structuredDataMethod = variableValue(metaData.structured_data_method, 'plugin')

    let schemaType = variableValue(metaData.schema_type, '')


    const { isMobile } = useIsMobile()

    const { fetchData } = useFetch();

    const [strJson, setStrJson] = useState(null)
    const [strError, setStrError] = useState('')
    const showSchemaResponse = (response, error) => {
        if (error) {
            setStrJson('')
            setStrError('Die Schema-Vorschau konnte nicht geladen werden. Bitte Seite neu laden oder die gespeicherten Schema-Daten prüfen.')
            return
        }
        setStrError('')
        setStrJson(typeof response === 'string' ? response : JSON.stringify(response ?? '', null, 2))
    }
    let PMB_GENERAL_NOTICE = constants.PMB_GENERAL_NOTICE || ''


    const disableReducer = (state, action) => {
        switch (action.type) {
            case 'SCHEMA_TYPE':
                return { ...state, schemaTypeDis: !state.schemaTypeDis }
            case 'COPY':
                return { ...state, copy: !state.copy }
            case 'COPY_FAILED':
                return { ...state, copy: !state.copy, copyIcon: faTriangleExclamation }
        }
    }

    const [reducerState, reducerDispatch] = useReducer(disableReducer, {
        schemaTypeDis: false,
        copyIcon: faCheck,
        copy: false
    })

    let token = useSelector((state) => state.metaData.token)


    useEffect(() => {
        if (!rsoRest || !token || !postId) {
            return
        }
        fetchData(rsoRest + "strdata?post_id=" + postId + "&schema_type=" + schemaType, {
            method: 'GET', headers: {
                'X-WP-Nonce': token
            }
        }, showSchemaResponse)
    }, [])

    let schemaTypeOptions = []

    Object.keys(schemaTypes).forEach((key) => {

        let item = schemaTypes[key]

        schemaTypeOptions.push(<option key={key} value={item}  >{key}</option>)
    })


    return <div className="tab-pane fade" id="nav-schema" role="tabpanel" aria-labelledby="nav-schema-tab">

        <div className={`card ${!isMobile ? 'p-5' : 'p-2'}`}>
            <div className="card-body bg-maryam shadow rounded d-flex" style={{ flexDirection: `${isMobile ? 'column' : 'row'}` }} >
                <table>

                    {!enableSchema ?
                        <tr>
                            <td colspan="2">
                                <p>you must first enable rso structured data in <a href={enableStructuredData} target="_blank" className="index-links">plugin settings</a></p>
                            </td>
                        </tr> :
                        <Fragment>
                            <tr>
                                <td>
                                    <label>Structured Data Method: <InfoIcon withBubble={true} icon={faInfoCircle} title="Choose how structured data is generated for this content." /></label>
                                </td>
                                <td>

                                    <div className="mb-10">
                                        <input type="radio" id="structured_data_method_plugin" name="structured_data_method" value="plugin" defaultChecked={structuredDataMethod == 'plugin'} />
                                        <label>Plugin Json Generator: <InfoIcon withBubble={true} icon={faInfoCircle} title="plugin json generator" /></label>
                                    </div>
                                    <div className="mb-10">
                                        <input type="radio" id="structured_data_method_custom" name="structured_data_method" value="custom" defaultChecked={structuredDataMethod == 'custom'} />
                                        <label>Custom Structured Data: <InfoIcon withBubble={true} icon={faInfoCircle} title="custom json" /></label>
                                    </div>
                                    <div className="mb-10">
                                        <input type="radio" id="structured_data_method_mixed" name="structured_data_method" value="mixed" defaultChecked={structuredDataMethod == 'mixed'} />
                                        <label>Mixed: <InfoIcon withBubble={true} icon={faInfoCircle} title="mixed structured data (plugin + custom)" /></label>
                                    </div>
                                    <div className="mb-10">
                                        <input type="radio" id="structured_data_method_none" name="structured_data_method" value="none" defaultChecked={structuredDataMethod == 'none'} />
                                        <label>None: <InfoIcon withBubble={true} icon={faInfoCircle} title="without structured data" /></label>
                                    </div>


                                </td>

                            </tr>

                            <tr>
                                <td>
                                    <label>Schema@Type: <InfoIcon withBubble={true} icon={faInfoCircle} title="schema type" /></label>
                                </td>
                                <td>
                                    <select disabled={reducerState.schemaTypeDis} name="schema_type" id="schema_type" defaultValue={schemaType} onChange={(event) => {
                                        reducerDispatch({ type: 'SCHEMA_TYPE' })
                                        let value = event.target.value
                                        fetchData(rsoRest + "strdata?post_id=" + postId + "&schema_type=" + value, {
                                            method: 'GET', headers: {
                                                'X-WP-Nonce': token
                                            }
                                        }, (response, error) => {

                                            showSchemaResponse(response, error)
                                            reducerDispatch({ type: 'SCHEMA_TYPE' })
                                        })
                                    }} >
                                        <option value="">All available schema types</option>
                                        {schemaTypeOptions}

                                    </select>
                                </td>

                            </tr>



                            <tr>
                                <td>
                                    <label>Custom Structured Data: <InfoIcon withBubble={true} icon={faInfoCircle} title="custom structured data as json" /></label>
                                </td>
                                <td>
                                    <textarea style={{ width: `${isMobile ? '100%' : 'auto'}` }} name="custom_structured_data" id="custom_structured_data" cols="50" rows="5" placeholder="custom structured data as json {}" defaultValue={metaData.custom_structured_data !== undefined ? metaData.custom_structured_data : ''} />
                                </td>
                            </tr>

                        </Fragment>

                    }



                </table>
                <div className="rounded rsosesu-notice-container shadow-in" style={{ width: `${isMobile ? '100%' : '50%'}`, height: '50vh' }} >
                    <div style={{ position: 'relative', overflow: 'auto' }} className="json-output-container" >
                        <span className="copy-icon" style={{ position: 'absolute', right: 10, cursor: 'copy' }} >
                            {reducerState.copy ?

                                <Fragment>
                                    <InfoIcon reverse={true} withBubble={true} icon={reducerState.copyIcon} title={reducerState.copyIcon == faCheck ? 'copied in clipboard' : 'page is not secure to copy in clipboard'} size="lg" />

                                </Fragment>
                                :
                                <Fragment>
                                    <InfoIcon reverse={true} withBubble={true} icon={faCopy} title="copy json" size="lg" onClick={(event) => {

                                        let isSecure = window.isSecureContext
                                        if (isSecure) {
                                            let jsonOutput = $(event.target).closest('.json-output-container').find('.json-output').text()
                                            navigator.clipboard.writeText(jsonOutput)
                                            reducerDispatch({ type: 'COPY' })
                                            setTimeout(() => {
                                                reducerDispatch({ type: 'COPY' })
                                            }, 5000)

                                        } else {

                                            reducerDispatch({ type: 'COPY_FAILED' })
                                        }


                                    }} />

                                </Fragment>
                            }

                        </span>

                        {strError && <p className="notice notice-error" role="alert">{strError}</p>}
                        <span className="json-output" style={{ padding: 5 }} >
                            {strJson}
                        </span>
                    </div>
                    <div className="tb-bg-warning" style={{ textAlign: 'justify', overflow: 'auto' }} >{PMB_GENERAL_NOTICE}</div>
                </div>
            </div>

        </div>
    </div>
}

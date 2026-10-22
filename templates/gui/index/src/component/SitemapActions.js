import { faExternalLink, faPuzzlePiece } from "@fortawesome/free-solid-svg-icons";
import parse from 'html-react-parser';
import { Fragment, useReducer } from "react";
import { useDispatch, useSelector } from "react-redux";
import useFetch from "../hook/useFetch";
import useIsMobile from "../hook/useIsMobile";
import { backdropActions } from "../store/backdrop-slice";
import InfoIcon from "./InfoIcon";
import LinkItem from "./LinkItem";
import Modal from "./Modal";

const isObjectRecord = (value) => value !== null && typeof value === 'object' && !Array.isArray(value)

const textValue = (value, fallback = '') => {
    return typeof value === 'string' ? value : fallback
}

const normalizeSitemapResponse = (response) => {
    if (!isObjectRecord(response)) {
        return {
            error: true,
            header: 'Sitemap Error',
            body: 'The sitemap service returned an invalid response.',
            links: []
        }
    }

    const reportedError = response.error === true
        || response.error === 1
        || response.error === '1'
        || response.error === 'true'
    const bodyRecord = isObjectRecord(response.body) ? response.body : null
    const rawLinks = bodyRecord && Array.isArray(bodyRecord.links) ? bodyRecord.links : null
    const links = (rawLinks || []).map((link) => {
        if (!isObjectRecord(link)) {
            return null
        }

        const sitemapPath = textValue(link.sitemap_path).trim()
        const sitemapName = textValue(link.sitemap_name).trim()

        if (!sitemapPath || !sitemapName) {
            return null
        }

        return {
            ...link,
            sitemap_path: sitemapPath,
            sitemap_name: sitemapName,
            sitemap_suffix: textValue(link.sitemap_suffix)
        }
    }).filter(Boolean)
    const malformedSuccess = !reportedError && rawLinks === null

    return {
        error: reportedError || malformedSuccess,
        header: textValue(response.header, malformedSuccess ? 'Sitemap Error' : ''),
        body: typeof response.body === 'string'
            ? response.body
            : textValue(bodyRecord?.message, malformedSuccess ? 'The sitemap service returned an invalid response.' : ''),
        links
    }
}

export default function SitemapActions(props) {

    const { isMobile } = useIsMobile()
    return <Fragment>
        {!isMobile ? <DesktopComponent /> : <MobileComponent />}
    </Fragment>

}

const DesktopComponent = (props) => {


    let settings = useSelector((state) => state.init.settings) || {}
    const sitemapIndex = typeof settings.sitemap_index === 'string' ? settings.sitemap_index : '#'


    const { fetchData } = useFetch()


    let rsoRest = useSelector((state) => state.init.rsoRest)
    let token = useSelector((state) => state.init.token)


    const componentReducer = (state, action) => {
        switch (action.type) {
            case 'TOGGLE_MODAL':
                return { ...state, showModal: !state.showModal }

            case 'MODAL_DATA':
                return { ...state, modalData: action.data }

            case 'SITEMAPS':
                return { ...state, sitemaps: action.data }
            case 'TOGGLE_DISABLE':

                return { ...state, disable: !state.disable }
            default:
                return state
        }
    }

    const [componentState, componentDispatch] = useReducer(componentReducer, {
        showModal: false,
        modalData: null,
        sitemaps: null,
        disable: false
    })

    let dispatch = useDispatch()




    return <div className=" p-3  mb-3" >
        <div className="grid-container-2-col mb-3" >
            <div>
                <div >
                    <div className="card shadow p-3  bg-white rounded">
                        <div className="card-body">

                            <h5 className="card-title">Static Sitemap</h5>
                            <p className="card-text">Generate downloadable sitemap files in the plugin directory.</p>
                            <button className="btn btn-secondary" type="button" onClick={() => {
                                componentDispatch({
                                    type: 'TOGGLE_DISABLE'
                                })
                                fetchData(rsoRest + 'event?event=' + ['generate-sitemaps'], {
                                    method: 'POST',
                                    headers: {
                                        'X-WP-Nonce': token
                                    }
                                }, (response) => {
                                    const result = normalizeSitemapResponse(response)

                                    if (result.error) {
                                        componentDispatch({
                                            type: 'MODAL_DATA',
                                            data: {
                                                header: result.header,
                                                body: result.body
                                            }
                                        })
                                        componentDispatch({
                                            type: 'TOGGLE_MODAL'
                                        })
                                        dispatch(backdropActions.toggleBackdrop())
                                    } else {
                                        const items = result.links.map((item, index) => <LinkItem link={item} key={index} />)

                                        componentDispatch({
                                            type: 'SITEMAPS',
                                            data: items
                                        })

                                    }

                                    componentDispatch({
                                        type: 'TOGGLE_DISABLE'
                                    })
                                })
                            }} disabled={componentState.disable} ><InfoIcon icon={faPuzzlePiece} />Generate Sitemap</button>
                        </div>
                    </div>
                </div>
            </div>


            <div>
                <div >
                    <div className="card shadow p-3  bg-white rounded">
                        <div className="card-body">

                            <h5 className="card-title">Dynamic Sitemap</h5>
                            <p className="card-text">Open the dynamically generated sitemap index.</p>
                            <a href={sitemapIndex} target="_blank" rel="noreferrer" className="btn btn-secondary" type="button" ><InfoIcon icon={faExternalLink} />Open Sitemap Index</a>
                        </div>
                    </div>
                </div>
            </div>


        </div>
        {
            componentState.sitemaps &&

            <div className="card shadow p-3  bg-white rounded">
                <div className="card-body">
                    <div className="grid-container-4-col" >
                        {componentState.sitemaps}
                    </div>
                </div>
            </div>
        }

        {componentState.showModal &&

            <Modal body={<div>{parse(String(componentState.modalData?.body ?? ''))}</div>}
                header={<strong>{parse(String(componentState.modalData?.header ?? ''))}</strong>}

                onClose={() => {
                    componentDispatch({
                        type: 'TOGGLE_MODAL'
                    })
                    dispatch(backdropActions.toggleBackdrop())
                }}

            />
        }


    </div>
}
const MobileComponent = (props) => {

    let settings = useSelector((state) => state.init.settings) || {}
    const sitemapIndex = typeof settings.sitemap_index === 'string' ? settings.sitemap_index : '#'

    const { fetchData } = useFetch()


    let rsoRest = useSelector((state) => state.init.rsoRest)
    let token = useSelector((state) => state.init.token)

    const componentReducer = (state, action) => {
        switch (action.type) {
            case 'TOGGLE_MODAL':
                return { ...state, showModal: !state.showModal }

            case 'MODAL_DATA':
                return { ...state, modalData: action.data }

            case 'SITEMAPS':
                return { ...state, sitemaps: action.data }
            case 'TOGGLE_DISABLE':

                return { ...state, disable: !state.disable }
            default:
                return state
        }
    }

    const [componentState, componentDispatch] = useReducer(componentReducer, {
        showModal: false,
        modalData: null,
        sitemaps: null,
        disable: false
    })

    let dispatch = useDispatch()


    return <div className=" p-3  mb-3" >
        <div >
            <div>
                <div className="mb-3" >
                    <div className="card shadow p-3  bg-white rounded">
                        <div className="card-body">

                            <h5 className="card-title">Static Sitemap</h5>
                            <p className="card-text">Generate downloadable sitemap files in the plugin directory.</p>
                            <button className="btn btn-secondary" type="button" onClick={() => {
                                componentDispatch({
                                    type: 'TOGGLE_DISABLE'
                                })
                                fetchData(rsoRest + 'event?event=' + ['generate-sitemaps'], {
                                    method: 'POST',
                                    headers: {
                                        'X-WP-Nonce': token
                                    }
                                }, (response) => {
                                    const result = normalizeSitemapResponse(response)

                                    if (result.error) {
                                        componentDispatch({
                                            type: 'MODAL_DATA',
                                            data: {
                                                header: result.header,
                                                body: result.body
                                            }
                                        })
                                        componentDispatch({
                                            type: 'TOGGLE_MODAL'
                                        })
                                        dispatch(backdropActions.toggleBackdrop())
                                    } else {
                                        const items = result.links.map((item, index) => <LinkItem className='mb-2' style={{ width: '100%' }} link={item} key={index} />)

                                        componentDispatch({
                                            type: 'SITEMAPS',
                                            data: items
                                        })

                                    }

                                    componentDispatch({
                                        type: 'TOGGLE_DISABLE'
                                    })
                                })
                            }} disabled={componentState.disable} ><InfoIcon icon={faPuzzlePiece} />Generate Sitemap</button>
                        </div>
                    </div>
                </div>
            </div>


            <div>
                <div className="mb-3" >
                    <div className="card shadow p-3  bg-white rounded">
                        <div className="card-body">

                            <h5 className="card-title">Dynamic Sitemap</h5>
                            <p className="card-text">Open the dynamically generated sitemap index.</p>
                            <a href={sitemapIndex} target="_blank" rel="noreferrer" className="btn btn-secondary" type="button" ><InfoIcon icon={faExternalLink} />Open Sitemap Index</a>
                        </div>
                    </div>
                </div>
            </div>


        </div>
        {
            componentState.sitemaps &&

            <div className="card shadow p-3  bg-white rounded">
                <div className="card-body">
                    {componentState.sitemaps}
                </div>
            </div>
        }

        {componentState.showModal &&

            <Modal body={<div>{parse(String(componentState.modalData?.body ?? ''))}</div>}
                header={<strong>{parse(String(componentState.modalData?.header ?? ''))}</strong>}

                onClose={() => {
                    componentDispatch({
                        type: 'TOGGLE_MODAL'
                    })
                    dispatch(backdropActions.toggleBackdrop())
                }}

            />
        }


    </div>
}

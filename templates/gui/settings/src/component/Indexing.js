
import { faInfoCircle } from "@fortawesome/free-solid-svg-icons";
import parse from 'html-react-parser';
import { Fragment, useReducer } from 'react';
import { useDispatch, useSelector } from 'react-redux';
import useFetch from '../hook/useFetch';
import useIsMobile from '../hook/useIsMobile';
import useVariable from '../hook/useVariable';
import { backdropActions } from '../store/backdrop-slice';
import { formActions } from '../store/form-slice';
import InfoIcon from './InfoIcon';
import Modal from './Modal';



const $ = window.jQuery;

export default function Indexing(props) {

    let option = useSelector((state) => state.option.option)

    let settings = useSelector((state) => state.settings.settings)

    let capability = useSelector((state) => state.settings.capability)


    let dispatch = useDispatch()

    const { variableValue, variableBoolean } = useVariable()



    let IndexnowKey = variableValue(option.rsosesu_indexnow_key)
    let rsosesu_enable_indexnow = variableValue(option.rsosesu_enable_indexnow)
    let rsosesu_enable_google_indexing = variableValue(option.rsosesu_enable_google_indexing)

    const appReducer = (state, action) => {
        switch (action.type) {
            case 'TOGGLE_MODAL':
                return { ...state, mountModal: !state.mountModal }
            case 'MODAL_DATA':
                return { ...state, modalData: action.data }
            case 'ENABLE_GOOGLE_INDEXING':
                return { ...state, enableGoogleIndexing: action.data }


        }
    }

    const [reducerState, reducerDispatch] = useReducer(appReducer, {
        mountModal: false,
        modalData: null,
        enableGoogleIndexing: rsosesu_enable_google_indexing

    })

    const { fetchData } = useFetch()

    let canManageOptions = variableValue(capability.manage_options)

    let rsosesu_google_indexing_json = variableValue(option.rsosesu_google_indexing_json)
    let rsosesu_google_indexing_configured = variableBoolean(variableValue(option.rsosesu_google_indexing_configured))

    let rsoRest = useSelector((state) => state.metaData.rsoRest)
    let token = useSelector((state) => state.metaData.token)

    const { isMobile } = useIsMobile()



    return <div className="tab-pane fade" id="nav-indexing" role="tabpanel" aria-labelledby="nav-indexing-tab">

        <div className={`${isMobile ? 'container' : 'grid-container-3-col'}`}>

            <div className="card shadow p-3  bg-white rounded">
                <div className="card-body">
                    <h5 className="card-title">IndexNow</h5>
                    <p className="card-text">Use IndexNow to notify supported search engines, including Bing and Yandex, when posts are updated.</p>
                    <p>API key:
                        {IndexnowKey}
                    </p>
                    <div className="flex-container mb-20 ">

                        <div>
                            <input type="checkbox" id="use_indexnow" name="rsosesu_enable_indexnow" defaultChecked={variableBoolean(rsosesu_enable_indexnow)}


                                onChange={(event) => {
                                    let target = $(event.target)
                                    let name = target.attr('name')
                                    let checked = target.is(':checked') ? 1 : null
                                    dispatch(formActions.setInput({
                                        key: name,
                                        value: checked
                                    }))

                                }}


                            />
                            <label className="use_indexnow">
                                Enable IndexNow
                            </label>
                        </div>


                    </div>


                </div>
            </div>



            <div className="card shadow p-3  bg-white rounded">
                <div className="card-body">
                    <h5 className="card-title">Google services</h5>
                    <p className="card-text">Use one encrypted service-account connection for Google Indexing and Search Console reporting.</p>
                    <p>How do I enable Google Indexing? <InfoIcon icon={faInfoCircle}
                        title="Open the Google Indexing setup guide."

                        onClick={() => {

                            fetchData(rsoRest + "event?event=" + ['get-info-modal-content'] + '&subject=google_indexing', {
                                method: 'POST', headers: {
                                    'X-WP-Nonce': token
                                }
                            }, (response) => {
                                reducerDispatch(
                                    {
                                        type: 'MODAL_DATA',
                                        data: variableValue(response)
                                    }
                                )

                                reducerDispatch({
                                    type: 'TOGGLE_MODAL'
                                })
                                dispatch(backdropActions.toggleBackdrop())

                            })


                        }}


                    /></p>
                    {reducerState.mountModal &&

                        <Modal body={<div>{parse(reducerState.modalData.body)}</div>}
                            header={<strong>{reducerState.modalData.header}</strong>}

                            onClose={() => {
                                reducerDispatch({
                                    type: 'TOGGLE_MODAL'
                                })
                                dispatch(backdropActions.toggleBackdrop())
                            }}

                        />
                    }



                    {canManageOptions &&


                        <Fragment>
                            <div className="google_indexing_chnage_container">
                                <p className="card-text">
                                    {rsosesu_google_indexing_configured ? 'Your Google service-account JSON file has been saved.' : 'Add a Google service-account JSON file to connect Google services.'}
                                </p>

                            </div>
                            <div className="mt-20 mb-20">
                                <input type="checkbox" id="rsosesu_enable_google_indexing" name="rsosesu_enable_google_indexing" defaultChecked={variableBoolean(rsosesu_enable_google_indexing)}

                                    onChange={(event) => {

                                        let target = $(event.target)
                                        let name = target.attr('name')
                                        let checked = target.is(':checked') ? 1 : null

                                        reducerDispatch({
                                            type: 'ENABLE_GOOGLE_INDEXING',
                                            data: target.is(':checked')
                                        })

                                        dispatch(formActions.setInput({
                                            key: name,
                                            value: checked
                                        }))

                                    }}

                                />
                                <label className="rsosesu_enable_google_indexing">
                                    Enable Google Indexing
                                </label>
                            </div>

                            <div className="google_indexing_saved_container">

                                <label htmlFor="rsosesu_google_indexing_json">Google service-account JSON</label>
                                <textarea name="rsosesu_google_indexing_json" placeholder={rsosesu_google_indexing_configured ? 'Leave blank to keep the saved credentials.' : 'Paste the service-account JSON object.'} id="rsosesu_google_indexing_json" rows="5" cols="50"
                                    defaultValue={rsosesu_google_indexing_json} onInput={(event) => {
                                        let target = $(event.target)
                                        let name = target.attr('name')

                                        dispatch(formActions.setInput({
                                            key: name,
                                            value: target.val()
                                        }))
                                    }} />
                                <small>The private key is encrypted before storage. Search Console remains disabled until it is connected from RSO → Search Opportunities.</small>

                            </div>
                        </Fragment>
                    }

                    {!canManageOptions &&

                        <p>You do not have permission to change this configuration (manage_options)</p>
                    }


                </div>
            </div>

        </div>

    </div>
}

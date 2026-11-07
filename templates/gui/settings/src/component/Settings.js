
import { useDispatch, useSelector } from 'react-redux';
import { constantsActions } from '../store/constants-slice';
import { optionActions } from '../store/option-slice';
import Cache from './Cache';
import Crawler from './Crawler';
import CronJob from './CronJob';
import Indexing from './Indexing';
import LastChangeInformation from './LastChangeInformation';
import Robots from './Robots';
import Schema from './Schema';
import Sitemap from './Sitemap';

import { faArrowsRotate, faPenToSquare, faSliders, faTrash } from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { Fragment, useEffect, useReducer, useRef, useState } from 'react';
import useFetch from '../hook/useFetch';
import { backdropActions } from '../store/backdrop-slice';
import { formActions } from '../store/form-slice';
import { settingsActions } from '../store/settings-slice';
import Backdrop from './Backdrop';
import InfoIcon from './InfoIcon';
import Modal from './Modal';


const $ = window.jQuery;

export default function Settings(props) {

    const { option, constants, settings, capability } = props

    let dispatch = useDispatch()

    dispatch(optionActions.setOption(option))
    dispatch(constantsActions.setConstants(constants))
    dispatch(settingsActions.setSettings(settings))
    dispatch(formActions.setInitState(option))
    dispatch(settingsActions.setCapability(capability))




    return <Wrapper>

        <Sitemap />
        <Robots />
        <Crawler />
        <Indexing />
        <CronJob />
        <Cache />
        <Schema />
        <LastChangeInformation />

        <Backdrop />

    </Wrapper>
}

const Wrapper = ({ children }) => {


    return <div className="container-fluid mt-20 rsosesu-pages rsosesu-modern-page rsosesu-modern-page--settings" >
        <header className="rsosesu-modern-header">
            <div>
                <span className="rsosesu-modern-kicker">Configuration</span>
                <h1>RSO settings</h1>
                <p>Configure indexing, crawler, sitemap, caching and structured data in one workspace.</p>
            </div>
            <span className="rsosesu-modern-header__icon" aria-hidden="true">
                <FontAwesomeIcon icon={faSliders} />
            </span>
        </header>
        <ActionButtons />
        <nav>
            <div className="nav nav-tabs" id="nav-tab" role="tablist">
                <button className="nav-link active" id="nav-sitemap-tab" data-bs-toggle="tab" data-bs-target="#nav-sitemap" type="button" role="tab" aria-controls="nav-sitemap" aria-selected="true">Sitemap</button>

                <button className="nav-link" id="nav-robots-tab" data-bs-toggle="tab" data-bs-target="#nav-robots" type="button" role="tab" aria-controls="nav-robots" aria-selected="false">Robots</button>

                <button className="nav-link" id="nav-crawler-tab" data-bs-toggle="tab" data-bs-target="#nav-crawler" type="button" role="tab" aria-controls="nav-crawler" aria-selected="false">Crawler</button>

                <button className="nav-link" id="nav-indexing-tab" data-bs-toggle="tab" data-bs-target="#nav-indexing" type="button" role="tab" aria-controls="nav-indexing" aria-selected="false">Indexing</button>

                <button className="nav-link" id="nav-cronjob-tab" data-bs-toggle="tab" data-bs-target="#nav-cronjob" type="button" role="tab" aria-controls="nav-cronjob" aria-selected="false">Cronjob</button>

                <button className="nav-link" id="nav-cache-tab" data-bs-toggle="tab" data-bs-target="#nav-cache" type="button" role="tab" aria-controls="nav-cache" aria-selected="false">Cache</button>

                <button className="nav-link" id="nav-schema-tab" data-bs-toggle="tab" data-bs-target="#nav-schema" type="button" role="tab" aria-controls="nav-schema" aria-selected="false">Schema</button>

                <button className="nav-link" id="nav-last-change-tab" data-bs-toggle="tab" data-bs-target="#nav-last-change" type="button" role="tab" aria-controls="nav-last-change" aria-selected="false">Last Change Information</button>

            </div>
        </nav>


        <div className="tab-content settings_panel" id="nav-tabContent">
            {children}
        </div>
        <ActionButtons />

    </div>
}

const ResetCacheComponent = (props) => {

    const { action, onAccept, actionDone ,icon} = props
    const [resetCaches, setResetCaches] = useState(false)
    const [progress, setProgress] = useState(false)

    const [loader, setLoader] = useState(false)
    const [actionName, setActionName] = useState(action)
    const [actionIcon,setActionIcon]=useState(icon)

    useEffect(() => {
        if (actionDone && resetCaches) {
            setActionName('Reset Caches')
            setActionIcon(faTrash)

        }
       
    }, [actionDone])

    return <div>
        <strong>Attention!!!</strong>
        <p>Resetting or updating settings affects caching.
            Caching can be reset if you check the checkbox.
            Depending on the number of pages you have, this may take a while, but you can delete or reset the caches manually in the Cache tab.
            If you do not reset the cache, the changes in settings have no effect on resources loaded from cache.
        </p>

        <label>Reset Caches</label>
        <input type='checkbox' name='reset_cahces' onChange={(event) => {
            setResetCaches($(event.target).is(':checked'))
        }} />


        <button type='button' className='btn btn-secondary mb-3 rsosesu-settings-action-btn' onClick={() => {
            onAccept(resetCaches)
            setProgress(true)
            setLoader(true)
        }}
            disabled={progress}

        ><InfoIcon icon={actionIcon} />{actionName}</button>
        {loader &&

            <progress style={{ marginLeft: 5 }} value={null} />

        }
    </div>
}


const ActionButtons = () => {

    let rsoRest = useSelector((state) => state.metaData.rsoRest)
    let token = useSelector((state) => state.metaData.token)

    const { fetchData } = useFetch()

    let formInputs = useSelector((state) => state.form.inputs)

    const reducer = (state, action) => {
        switch (action.type) {

            case 'MODAL_DATA':
                return { ...state, modalData: action.data }
            case 'TOGGLE_MODAL':
                return { ...state, showModal: !state.showModal }
            case 'ACTION_DONE':
                return { ...state, actionDone: action.data }


        }
    }

    const [reducerState, reducerDispatch] = useReducer(reducer, {

        modalData: null,
        showModal: false,
        actionDone: false

    })

    let dispatch = useDispatch()

    let actionRef = useRef()

    actionRef.current = reducerState.actionDone

    return <Fragment>
        <div className="actions-container mt-10 mb-10">
            <button type="button" className="btn btn-secondary" name="setting_actions" value="save" style={{ marginRight: 5 }}

                onClick={() => {

                    reducerDispatch({
                        type: 'MODAL_DATA',
                        data: {
                            action: 'Update',
                            header: 'Update Settings',
                            icon:faPenToSquare,
                            onClick(resetCaches) {
                                reducerDispatch({
                                    type: 'ACTION_DONE',
                                    data: false
                                })
                                fetchData(rsoRest + 'event?event=update-settings', {
                                    method: 'POST', body: JSON.stringify(formInputs), headers: {
                                        'X-WP-Nonce': token
                                    }
                                }, (response) => {
                                    reducerDispatch({
                                        type: 'ACTION_DONE',
                                        data: true
                                    })
                                    if (resetCaches) {
                                        fetchData(rsoRest + 'event?event=reset-all-caches', {
                                            method: 'POST', headers: {
                                                'X-WP-Nonce': token
                                            }
                                        }, (response) => {


                                            window.location.reload()
                                        })


                                    } else {

                                        window.location.reload()
                                    }

                                })

                            },
                            onClose() {
                                reducerDispatch({
                                    type: 'TOGGLE_MODAL'
                                })
                                dispatch(backdropActions.toggleBackdrop())

                                if (actionRef.current) {
                                    window.location.reload()
                                }
                            }
                        }
                    })
                    dispatch(backdropActions.toggleBackdrop())
                    reducerDispatch({
                        type: 'TOGGLE_MODAL'
                    })


                }}

            >

                Update settings</button>
            <button type="button" className="btn btn-secondary" name="setting_actions" id="reset_settings" value="reset"

                onClick={() => {

                    reducerDispatch({
                        type: 'MODAL_DATA',
                        data: {
                            action: 'Reset',
                            header: 'Reset Settings',
                            icon:faArrowsRotate,
                            onClick(resetCaches) {
                                reducerDispatch({
                                    type: 'ACTION_DONE',
                                    data: false
                                })
                                fetchData(rsoRest + 'event?event=reset-settings', {
                                    method: 'POST', headers: {
                                        'X-WP-Nonce': token
                                    }
                                }, (response) => {
                                    reducerDispatch({
                                        type: 'ACTION_DONE',
                                        data: true
                                    })

                                    if (resetCaches) {
                                        fetchData(rsoRest + 'event?event=reset-all-caches', {
                                            method: 'POST', headers: {
                                                'X-WP-Nonce': token
                                            }
                                        }, (response) => {

                                            window.location.reload()
                                        })


                                    } else {

                                        window.location.reload()
                                    }


                                })
                            },
                            onClose() {
                                reducerDispatch({
                                    type: 'TOGGLE_MODAL'
                                })
                                dispatch(backdropActions.toggleBackdrop())

                                if (actionRef.current) {
                                    window.location.reload()
                                }


                            }
                        }
                    })
                    dispatch(backdropActions.toggleBackdrop())
                    reducerDispatch({
                        type: 'TOGGLE_MODAL'
                    })


                }}

            >

                Reset settings</button>

        </div>
        {
            reducerState.showModal &&
            <Modal body={<ResetCacheComponent onAccept={(resetCaches) => {
                reducerState.modalData.onClick(resetCaches)
            }
            }

                action={reducerState.modalData.action}
                actionDone={actionRef.current}
                icon={reducerState.modalData.icon}
            />}
                header={<strong>{reducerState.modalData.header}</strong>}

                onClose={() => {
                    reducerState.modalData.onClose()
                }}

            />
        }
    </Fragment>
}

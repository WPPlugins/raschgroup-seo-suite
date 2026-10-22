
import { faInfoCircle } from "@fortawesome/free-solid-svg-icons"
import { useReducer } from "react"
import { useDispatch, useSelector } from "react-redux"
import useVariable from "../hook/useVariable"
import { backdropActions } from "../store/backdrop-slice"
import { formActions } from "../store/form-slice"
import InfoIcon from "./InfoIcon"
import Modal from "./Modal"


const $ = window.jQuery;

export default function SitemapSource(props) {


    let option = useSelector((state) => state.option.option)
  
    let dispatch = useDispatch()

    const { variableValue } = useVariable()

    const reducer = (state, action) => {
        switch (action.type) {
            case 'TOGGLE_MODAL_DYNAMIC':
                return { ...state, mountDynamicModal: !state.mountDynamicModal }
            case 'TOGGLE_MODAL_STATIC':
                return { ...state, mountStaticModal: !state.mountStaticModal }
        }
    }

    const [reducerState, reducerDispatch] = useReducer(reducer, {
        mountStaticModal: false,
        mountDynamicModal: false


    })



    return <div className="card shadow p-3  bg-white rounded">
        <div className="card-body">
            <h5 className="card-title">Sitemap Source</h5>
            <p className="card-text">Choose the source used to generate your sitemaps.</p>

            <div style={{ marginBottom: 30 }}>
                <strong>Dynamic</strong>
                <p>Generates sitemaps dynamically when sitemap.xml or sitemap_index.xml is requested.
                </p>
                <p><strong>Parse post HTML</strong> is more detailed but takes longer.
                    <InfoIcon icon={faInfoCircle} title="Use this option to include XHTML links, images, and videos found outside the post content, such as in the page header or footer."

                        onClick={() => {
                            reducerDispatch({
                                type: 'TOGGLE_MODAL_DYNAMIC'
                            })
                            dispatch(backdropActions.toggleBackdrop())


                        }}


                    />
                </p>
                {reducerState.mountDynamicModal &&

                    <Modal body={<div>Use this option to include XHTML links, images, and videos found outside the post content, such as in the page header or footer.</div>}
                        header={<strong>Parse Post Html</strong>}

                        onClose={() => {
                            reducerDispatch({
                                type: 'TOGGLE_MODAL_DYNAMIC'
                            })
                            dispatch(backdropActions.toggleBackdrop())
                        }}

                    />
                }


                <div className="mb-10" >

                    <input name="rsosesu_sm_dynamic_source" value="content" type="radio" id="rsosesu_sm_dynamic_source" defaultChecked={variableValue(option.rsosesu_sm_dynamic_source) == 'content'}

                        onChange={(event) => {
                            let target = $(event.target)
                            let name = target.attr('name')
                            dispatch(formActions.setInput({
                                key: name,
                                value: target.val(),
                                type: 'single'

                            }))
                        }}


                    />
                    <label>
                        Post content <InfoIcon withBubble={true} icon={faInfoCircle}  title="Uses the WordPress post content."/>
                    </label>

                </div>

                <div className="mb-10" >
                    <input name="rsosesu_sm_dynamic_source" value="html" type="radio" id="rsosesu_sm_dynamic_source" defaultChecked={variableValue(option.rsosesu_sm_dynamic_source) == 'html'}

                        onChange={(event) => {
                            let target = $(event.target)
                            let name = target.attr('name')
                            dispatch(formActions.setInput({
                                key: name,
                                value: target.val(),
                                type: 'single'

                            }))
                        }}



                    />

                    <label>
                        Parse post HTML <InfoIcon icon={faInfoCircle} withBubble={true} delay={3000} title="Uses the complete HTML of the page." />
                    </label>
                </div>
            </div>


            <div>
                <strong>Static</strong>
                <p>Generates downloadable sitemap files.</p>
                <p><strong>Parse post HTML</strong> is more detailed but takes longer.
                    <InfoIcon icon={faInfoCircle} title="Use this option to include XHTML links, images, and videos found outside the post content, such as in the page header or footer."

                        onClick={() => {
                            reducerDispatch({
                                type: 'TOGGLE_MODAL_STATIC'
                            })
                            dispatch(backdropActions.toggleBackdrop())

                        }}


                    />
                </p>
                {reducerState.mountStaticModal &&

                    <Modal body={<div>Use this option to include XHTML links, images, and videos found outside the post content, such as in the page header or footer.</div>}
                        header={<strong>Parse Post Html</strong>}

                        onClose={() => {
                            reducerDispatch({
                                type: 'TOGGLE_MODAL_STATIC'
                            })
                            dispatch(backdropActions.toggleBackdrop())
                        }}

                    />
                }

                <div className="mb-10" >

                    <input name="rsosesu_sm_static_source" value="content" type="radio" id="rsosesu_sm_static_source" defaultChecked={variableValue(option.rsosesu_sm_static_source) == 'content'}

                        onChange={(event) => {
                            let target = $(event.target)
                            let name = target.attr('name')
                            dispatch(formActions.setInput({
                                key: name,
                                value: target.val(),
                                type: 'single'

                            }))
                        }}


                    />
                    <label>
                        Post content <InfoIcon icon={faInfoCircle} withBubble={true}  title="Uses the WordPress post content."/>
                    </label>

                </div>

                <div className="mb-10" >
                    <input name="rsosesu_sm_static_source" value="html" type="radio" id="rsosesu_sm_static_source" defaultChecked={variableValue(option.rsosesu_sm_static_source) == 'html'}

                        onChange={(event) => {
                            let target = $(event.target)
                            let name = target.attr('name')
                            dispatch(formActions.setInput({
                                key: name,
                                value: target.val(),
                                type: 'single'

                            }))
                        }}

                    />

                    <label>
                        Parse post HTML <InfoIcon icon={faInfoCircle} withBubble={true} delay={3000} title="Uses the complete HTML of the page." />
                    </label>
                </div>
            </div>


        </div>
    </div>
}
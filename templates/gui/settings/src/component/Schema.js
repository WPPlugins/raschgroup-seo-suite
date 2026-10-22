import { faInfoCircle } from "@fortawesome/free-solid-svg-icons";
import { useReducer } from 'react';
import { useDispatch, useSelector } from 'react-redux';
import useIsMobile from '../hook/useIsMobile';
import useVariable from '../hook/useVariable';
import { backdropActions } from '../store/backdrop-slice';
import { formActions } from '../store/form-slice';
import InfoIcon from './InfoIcon';
import Modal from './Modal';



const $ = window.jQuery;

export default function Schema(props) {


    let option = useSelector((state) => state.option.option)
    let constants = useSelector((state) => state.constants.constants)
    let settings = useSelector((state) => state.settings.settings)


    let dispatch = useDispatch()

    const { variableValue, variableBoolean } = useVariable()

    let rsosesu_enable_schema = variableValue(option.rsosesu_enable_schema)

    const reducer = (state, action) => {
        switch (action.type) {
            case 'TOGGLE_MODAL':
                return { ...state, mountModal: !state.mountModal }
        }
    }

    const [reducerState, reducerDispatch] = useReducer(reducer, {
        mountModal: false,


    })

    const {isMobile}=useIsMobile()


    return <div className="tab-pane fade" id="nav-schema" role="tabpanel" aria-labelledby="nav-schema-tab">

        <div className={`${isMobile ? 'container':'grid-container-3-col'}`}>

            <div className="card shadow p-3  bg-white rounded">
                <div className="card-body">

                    <div>

                        <input type="checkbox" id="rsosesu_enable_schema" name="rsosesu_enable_schema" value="1" defaultChecked={variableBoolean(rsosesu_enable_schema)}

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
                        <label>Enable Structured Data <InfoIcon icon={faInfoCircle}
                            onClick={() => {
                                reducerDispatch({
                                    type: 'TOGGLE_MODAL'
                                })
                                dispatch(backdropActions.toggleBackdrop())



                            }}

                            title="Structured data is output in headers and the output of other plugins is switched off (Yoast,...).
                        you can configure the setting of structured data in each post page or cpt"/>
                        </label>

                        {reducerState.mountModal &&

                            <Modal body={<div>Structured data is output in headers and the output of other plugins is switched off (Yoast,...).
                                you can configure the setting of structured data in each post page or cpt</div>}
                                header={<strong>Enable Schema</strong>}

                                onClose={() => {
                                    reducerDispatch({
                                        type: 'TOGGLE_MODAL'
                                    })
                                    dispatch(backdropActions.toggleBackdrop())
                                }}

                            />
                        }



                    </div>

                </div>
            </div>


        </div>


    </div>
}

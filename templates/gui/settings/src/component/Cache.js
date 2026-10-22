import { faArrowsRotate, faTrash } from "@fortawesome/free-solid-svg-icons";
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { Fragment, useState } from 'react';
import { useDispatch, useSelector } from 'react-redux';
import useFetch from '../hook/useFetch';
import useIsMobile from '../hook/useIsMobile';
import useVariable from '../hook/useVariable';
import { formActions } from '../store/form-slice';




const $ = window.jQuery;

export default function Cache(props) {

    let option = useSelector((state) => state.option.option) || {}
    let constants = useSelector((state) => state.constants.constants) || {}
    let settings = useSelector((state) => state.settings.settings) || {}


    let dispatch = useDispatch()

    const { variableValue } = useVariable()

    let TO_CACHE = variableValue(constants.TO_CACHE, {})

    let toCacheItems = []



    Object.keys(TO_CACHE).forEach((key) => {

        let item = TO_CACHE[key]

        if (item === undefined || item === null) {
            return
        }
        toCacheItems.push(
            <ToCacheItem key={key} toCache={item} />
        )


    })

    const { isMobile } = useIsMobile()




    return <div className="tab-pane fade" id="nav-cache" role="tabpanel" aria-labelledby="nav-cache-tab">

        <div className={`${isMobile ? 'container' : 'grid-container-2-col'}`} style={isMobile ? { padding: 5 } : {}} >

            <div className="card shadow p-3  bg-white rounded">
                <div className="card-body">

                    <table className='table table-striped' >
                        <thead>
                            <tr>
                                <th>
                                    Cache
                                </th>
                                <th>
                                    Reset
                                </th>
                                <th>
                                    Delete
                                </th>
                                <th>
                                    Retention
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {toCacheItems}
                        </tbody>

                    </table>

                </div>
            </div>


        </div>


    </div>
}

const ToCacheItem = (props) => {

    const { toCache } = props
    const cacheName = String(toCache ?? '')

    let rsoRest = useSelector((state) => state.metaData.rsoRest)
    let token = useSelector((state) => state.metaData.token)

    const { fetchData } = useFetch()

    const [disable, setDisable] = useState(false)

    const { variableValue } = useVariable()


    let option = useSelector((state) => state.option.option) || {}
    let constants = useSelector((state) => state.constants.constants) || {}

    let optionName = `rsosesu_${cacheName}_caching_limit`
    let cachingLimit = variableValue(option[optionName])

    let timeConstants = variableValue(constants.time_constants, {})


    let dispatch = useDispatch()

    let timeConstantItems = []
    Object.keys(timeConstants).forEach((key) => {
        let item = timeConstants[key]

        timeConstantItems.push(<option value={item} key={key} >{key}</option>)
    })

    return <Fragment>

        <tr>
            <td>
                {cacheName.toUpperCase()}
            </td>
            <td>
                <button type='button'
                    className='btn btn-secondary'
                    onClick={() => {
                        setDisable(true)
                        fetchData(rsoRest + 'event?event=reset-caches&cache=' + cacheName, {
                            method: 'POST', headers: {
                                'X-WP-Nonce': token
                            }
                        }, (response) => {
                            setDisable(false)

                        })

                    }}

                    disabled={disable}


                ><FontAwesomeIcon icon={faArrowsRotate} /></button>
            </td>
            <td>
                <button type='button' className='btn btn-secondary'

                    onClick={() => {
                        setDisable(true)
                        fetchData(rsoRest + 'event?event=delete-caches&cache=' + cacheName, {
                            method: 'POST', headers: {
                                'X-WP-Nonce': token
                            }
                        }, (response) => {
                            setDisable(false)

                        })

                    }}

                    disabled={disable}


                ><FontAwesomeIcon icon={faTrash} /></button>

            </td>

            <td>
                {cacheName === 'sitemap' ?
                    <select name={optionName} defaultValue={cachingLimit} onChange={(event) => {
                        let target = $(event.target)
                        let name = target.attr('name')

                        dispatch(formActions.setInput({
                            key: name,
                            value: target.val()
                        }))
                    }} >
                        {timeConstantItems}
                    </select>
                    : <span>6 hours (API transient cache)</span>
                }
            </td>
        </tr>
    </Fragment>


}

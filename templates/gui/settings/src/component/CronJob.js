import { useEffect, useReducer } from 'react';
import { useDispatch, useSelector } from 'react-redux';
import useFetch from '../hook/useFetch';
import useIsMobile from '../hook/useIsMobile';
import useVariable from '../hook/useVariable';
import { formActions } from '../store/form-slice';



const $ = window.jQuery;

export default function CronJob(props) {

    let option = useSelector((state) => state.option.option) || {}
    let constants = useSelector((state) => state.constants.constants) || {}
    let settings = useSelector((state) => state.settings.settings) || {}


    let dispatch = useDispatch()

    const { variableValue } = useVariable()


    let CRONJOBS = variableValue(constants.CRONJOBS, {})


    let cronjobItems = []

    Object.keys(CRONJOBS).forEach((key) => {
        let item = CRONJOBS[key]
        if (typeof item !== 'string' || item.length === 0) {
            return
        }

        cronjobItems.push(<CronJobItem key={key} cronjob={item} />)

    })

    const {isMobile}=useIsMobile()


    return <div className="tab-pane fade" id="nav-cronjob" role="tabpanel" aria-labelledby="nav-cronjob-tab">

        <div className={`${isMobile ? 'container':'grid-container-3-col'}`} >


            {cronjobItems}


        </div>


    </div>
}


const CronJobItem = (props) => {
    const { cronjob } = props

    const { variableValue, variableBoolean } = useVariable()


    let constants = useSelector((state) => state.constants.constants) || {}
    let option = useSelector((state) => state.option.option) || {}

    let CRONJOB_FREQUENCIES = variableValue(constants.CRONJOB_FREQUENCIES, {})


    let nextRunOption = `rsosesu_${cronjob}_cronjob_next_run`
    let nextRun = variableValue(option[nextRunOption])
    let cronjobParts = cronjob.split('_')
    let cronjobName = cronjobParts[0].toUpperCase()
    cronjobParts.shift()

    if (cronjobParts.length !== 0) {
        cronjobParts.map((item, index) => {
            cronjobName += ' ' + item
        })
    }

    let disabledOption = `rsosesu_${cronjob}_disabled`

    let disabled = variableValue(option[disabledOption])

    let frequencyOption = `rsosesu_${cronjob}_cronjob_frequency`
    let frequency = variableValue(option[frequencyOption])

    let reports = variableValue(option.rsosesu_cronjob_reports, {})
    let report = reports && typeof reports === 'object' ? reports[cronjob] : null



    const formatNextRun = (timestamp) => {
        let date = new Date(timestamp*1000)
       
        let year = date.getFullYear()
        let month =(date.getMonth()+1).toString().padStart(2, '0')
        let day = date.getDate().toString().padStart(2, '0')
        let hour = date.getHours().toString().padStart(2, '0')
        let minute = date.getMinutes().toString().padStart(2, '0')
        let secend = date.getSeconds().toString().padStart(2, '0')



        return `${year}-${month}-${day}\T${hour}:${minute}`
    }

    const isNumeric = (num) => (typeof (num) === 'number' || typeof (num) === "string" && num.trim() !== '') && !isNaN(num);


    let frequencyOptions = []

    Object.keys(CRONJOB_FREQUENCIES).forEach((key) => {
        let item = CRONJOB_FREQUENCIES[key]
        frequencyOptions.push(<option value={key} key={key} >
            {item}
        </option>)
    })

    const { fetchData } = useFetch()

    const reducer = (state, action) => {
        switch (action.type) {
            case 'NEXT_RUN':
                return { ...state, nextRun: action.data }
            case 'EXECUTE_CRONJOB':
                return { ...state, execiteCronjob: !state.execiteCronjob }


        }
    }

    const [reducerState, reducerDispatch] = useReducer(reducer, {
        nextRun: null,
        execiteCronjob: false
    })

    let rsoRest = useSelector((state) => state.metaData.rsoRest)
    let token=useSelector((state)=>state.metaData.token)

    let dispatch=useDispatch()

    useEffect(() => {
        
        fetchData(rsoRest + 'setting?setting=' + ['cronjob_nextrun'] + '&job=' + cronjob, { method: 'GET',headers:{
            'X-WP-Nonce':token
        } }, (response) => {
            reducerDispatch(
                {
                    type: 'NEXT_RUN',
                    data: variableValue(response?.cronjob_nextrun)
                }
            )
        })
    }, [])

 

    return <div className="card shadow p-3  bg-white rounded">
        <div className="card-body">

            <div className="mb-10" >
                <label >
                    Deactivate {cronjobName} cronjob
                </label>

                <input id={`rsosesu_${cronjob}_disabled`} name={`rsosesu_${cronjob}_disabled`} type="checkbox" value="1"
                    defaultChecked={variableBoolean(disabled)}
                    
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
            </div>

            <div className="mb-10">

                <label htmlFor={`rsosesu_${cronjob}_cronjob_frequency`}>
                    {cronjobName} Frequency
                </label>
                <select className="cronjob-frequency" id={`rsosesu_${cronjob}_cronjob_frequency`} name={`rsosesu_${cronjob}_cronjob_frequency`} defaultValue={frequency} 
                
                onChange={(event) => {
                    let target = $(event.target)
                    let name = target.attr('name')
                    
                    dispatch(formActions.setInput({
                        key: name,
                        value: target.val()
                    }))
                    fetchData(rsoRest + 'setting?setting=' + ['cronjob_nextrun'] + '&job=' + cronjob, { method: 'GET',headers:{
                        'X-WP-Nonce':token
                    } }, (response) => {
                        reducerDispatch(
                            {
                                type: 'NEXT_RUN',
                                data: variableValue(response?.cronjob_nextrun)
                            }
                        )
                    })

                }}
                
                >

                    {

                        frequencyOptions

                    }


                </select>
            </div>
            <div className="mb-10">

                <label htmlFor={`rsosesu_${cronjob}_cronjob_next_run`}>
                    {cronjobName} Next Run
                </label>

                <input className="cronjob-datepicker" type="datetime-local" id={`rsosesu_${cronjob}_cronjob_next_run`}
                    name={`rsosesu_${cronjob}_cronjob_next_run`}
                    defaultValue={isNumeric(nextRun) ? formatNextRun(nextRun) : nextRun}
                    
                    onChange={(event) => {
                        let target = $(event.target)
                        let name = target.attr('name')
                       
                        dispatch(formActions.setInput({
                            key: name,
                            value: target.val()
                        }))

                        fetchData(rsoRest + 'setting?setting=' + ['cronjob_nextrun'] + '&job=' + cronjob, { method: 'GET',headers:{
                        'X-WP-Nonce':token
                    } }, (response) => {
                            reducerDispatch(
                                {
                                    type: 'NEXT_RUN',
                                    data: variableValue(response?.cronjob_nextrun)
                                }
                            )
                        })

                    }}
                    
                    />

            </div>
            <p><strong>Report: </strong>
                {report}
            </p>

            <p><strong>Next run: </strong>
                {reducerState.nextRun}

            </p>

            <div>

                <button type="button" id="cronjob-<?= $rsosesu_cronjob ?>-btn"  className="btn btn-secondary run-cronjob-btn"

                    onClick={() => {

                        reducerDispatch({
                            type:'EXECUTE_CRONJOB'
                        })

                        fetchData(rsoRest + 'event?event=' + ['run-cronjob']+'&job='+cronjob, { method: 'POST',headers:{
                        'X-WP-Nonce':token
                    } }, (response) => {
                            
                            reducerDispatch({
                                type:'EXECUTE_CRONJOB'
                            })
                        })



                    }}

                >
                    {reducerState.execiteCronjob &&

                        <div className="spinner-grow spinner-grow-sm" role="status">
                        </div>
                    }



                    Run now</button>

            </div>

        </div>
    </div>


}

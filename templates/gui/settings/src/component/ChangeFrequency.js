import { useDispatch, useSelector } from "react-redux"
import useVariable from "../hook/useVariable"
import { formActions } from "../store/form-slice"




const $ = window.jQuery;

export default function ChangeFrequency(props) {


    let option = useSelector((state) => state.option.option) || {}
    let constants = useSelector((state) => state.constants.constants) || {}

    let dispatch = useDispatch()

    const { variableValue } = useVariable()



    let frequencies = variableValue(constants.CHANGE_FREQUENCIES, {})

    let cfHome = variableValue(option.rsosesu_cf_home)


    let frequencyOptions = []

    Object.keys(frequencies).forEach((key) => {
        let item = frequencies[key]

        frequencyOptions.push(<FrequencyOption key={key} frequency={item} />)
    })

    let defaultPostTypes = variableValue(constants.post_types, {})
    let postTypeOptions = []

    Object.keys(defaultPostTypes).forEach((key) => {
        let item = defaultPostTypes[key]
        let optionName = `rsosesu_cf_${key}`
        let selectedFrequency = variableValue(option[optionName])
        postTypeOptions.push(<div key={key}  style={{flexDirection:'column',display:'flex',margin:5}}>
            <label htmlFor={`rsosesu_cf_${key}`}  >
                {String(item ?? '').toUpperCase()}
            </label>
            <select id={`rsosesu_cf_${key}`} name={`rsosesu_cf_${key}`} className="m-0"  defaultValue={selectedFrequency} onChange={(event) => {
                let target = $(event.target)
                let name = target.attr('name')
                dispatch(formActions.setInput({
                    key: name,
                    value: target.val(),
                    type: 'single'

                }))
            }} >
                {frequencyOptions}
            </select>
        </div>)

    })

    return <div className="card shadow p-3  bg-white rounded">
        <div className="card-body">

            <h5 className="card-title">Change Frequency</h5>
            <p className="card-text">Set how often each content type is expected to change.</p>


            <div className="flex-container mb-20 "  >


                <div  style={{flexDirection:'column',display:'flex',margin:5}} >

                    <label htmlFor="rsosesu_cf_home"  >
                        Home
                    </label>
                    <select id="rsosesu_cf_home" name="rsosesu_cf_home" className="m-0"  defaultValue={cfHome} onChange={(event) => {
                        let target = $(event.target)
                        let name = target.attr('name')
                        dispatch(formActions.setInput({
                            key: name,
                            value: target.val(),
                            type: 'single'

                        }))
                    }} >
                        {frequencyOptions}
                    </select>

                </div>

                {postTypeOptions}


            </div>


        </div>
    </div>



}

const FrequencyOption = (props) => {
    const { frequency } = props

    return <option value={frequency}>
        {String(frequency ?? '').toUpperCase()}
    </option>

}
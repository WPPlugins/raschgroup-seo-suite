import { faInfoCircle } from "@fortawesome/free-solid-svg-icons"
import { useDispatch, useSelector } from "react-redux"
import useVariable from "../hook/useVariable"
import { formActions } from "../store/form-slice"
import InfoIcon from "./InfoIcon"



const $ = window.jQuery;

export default function Priority(props) {

    let option = useSelector((state) => state.option.option) || {}
    let constants = useSelector((state) => state.constants.constants) || {}

    let dispatch = useDispatch()

    const { variableValue } = useVariable()

    let priorityMethod = variableValue(option.rsosesu_pr_method)

    let priorities = variableValue(constants.PRIORITIES, {})

    let prHome = variableValue(option.rsosesu_pr_home)


    let priorityOptions = []

    Object.keys(priorities).forEach((key) => {
        let item = priorities[key]

        priorityOptions.push(<PriorityOption key={key} priority={item} />)
    })

    let defaultPostTypes = variableValue(constants.post_types, {})
    let postTypeOptions=[]

    Object.keys(defaultPostTypes).forEach((key) => {
        let item = defaultPostTypes[key]
        let optionName = `rsosesu_pr_${key}`
        let selectedPriority = variableValue(option[optionName])
        postTypeOptions.push(<div key={key} style={{flexDirection:'column',display:'flex',margin:5}}>
            <label htmlFor={`rsosesu_pr_${key}`}   >
                {String(item ?? '').toUpperCase()}
            </label>
            <select id={`rsosesu_pr_${key}`} name={`rsosesu_pr_${key}`} className="m-0" defaultValue={selectedPriority} onChange={(event)=>{
                      let target = $(event.target)
                      let name = target.attr('name')
                    dispatch(formActions.setInput({
                        key: name,
                        value: target.val(),
                        type: 'single'
    
                    }))
                }} >
                {priorityOptions}
            </select>
        </div>)

    })

    return <div className="card shadow p-3  bg-white rounded">
        <div className="card-body">
            <h5 className="card-title">Priorities</h5>
            <p className="card-text">Set sitemap priorities for posts, pages, categories, and custom post types.</p>


            <div className="mb-10" >

                <input name="rsosesu_pr_method" value="comment" type="radio" id="rsosesu_pr_method_comment" defaultChecked={priorityMethod == 'comment'} onChange={(event)=>{
                      let target = $(event.target)
                      let name = target.attr('name')
                    dispatch(formActions.setInput({
                        key: name,
                        value: target.val(),
                        type: 'single'
    
                    }))
                }}  />
                <label>
                    Priority by comment count <InfoIcon delay={5000} withBubble={true} icon={faInfoCircle} title="Calculated per URL from approved comments relative to the most-commented URL of the same content type. Fixed priority is used when no comments exist." />
                </label>

            </div>

            <div className="mb-10" >
                <input name="rsosesu_pr_method" value="static" type="radio" id="rsosesu_pr_method_static" defaultChecked={priorityMethod == 'static'} onChange={(event)=>{
                      let target = $(event.target)
                      let name = target.attr('name')
                    dispatch(formActions.setInput({
                        key: name,
                        value: target.val(),
                        type: 'single'
    
                    }))
                }} />

                <label>
                    Fixed priority <InfoIcon delay={3000} withBubble={true} icon={faInfoCircle} title="Uses the selected priority for each content type." />
                </label>
            </div>



            <div className="flex-container mb-20 ">


                <div style={{flexDirection:'column',display:'flex',margin:5}} >

                    <label htmlFor="rsosesu_pr_home"  >
                        Home
                    </label>
                    <select id="rsosesu_pr_home" name="rsosesu_pr_home" className="m-0" defaultValue={prHome} onChange={(event)=>{
                      let target = $(event.target)
                      let name = target.attr('name')
                    dispatch(formActions.setInput({
                        key: name,
                        value: target.val(),
                        type: 'single'
    
                    }))
                }} >
                        {priorityOptions}
                    </select>

                </div>

                {postTypeOptions}


            </div>


        </div>
    </div>
}

const PriorityOption = (props) => {
    const { priority } = props

    return <option value={priority}>
        {String(priority ?? '').toUpperCase()}
    </option>

}

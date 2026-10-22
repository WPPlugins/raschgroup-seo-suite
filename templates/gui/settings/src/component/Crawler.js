import { useDispatch, useSelector } from 'react-redux';
import useIsMobile from '../hook/useIsMobile';
import useVariable from '../hook/useVariable';
import { formActions } from '../store/form-slice';




const $ = window.jQuery;

export default function Crawler(props){

    let option = useSelector((state) => state.option.option)
    let constants = useSelector((state) => state.constants.constants)
    let settings = useSelector((state) => state.settings.settings)
  

    let dispatch = useDispatch()

    const { variableValue } = useVariable()

    let pdf_posts_pre_page=variableValue(option.rsosesu_pdf_posts_pre_page)

    const {isMobile}=useIsMobile()

    return  <div className="tab-pane fade" id="nav-crawler" role="tabpanel" aria-labelledby="nav-crawler-tab">

    <div className={`${isMobile ? 'container':'grid-container-3-col'}`}>

        <div className="card shadow p-3  bg-white rounded">
            <div className="card-body">
                <h5 className="card-title">Posts per Crawler Report PDF Page</h5>
                <p className="card-text">Set the number of posts shown on each PDF page.</p>
                <p className="card-text">The default is <strong>30</strong>.</p>

                <div className="flex-container mb-20 ">

                    <input type="number" id="rsosesu_pdf_posts_pre_page" name="rsosesu_pdf_posts_pre_page" min='0' defaultValue={pdf_posts_pre_page} 
                    
                    
                    onInput={(event) => {
                        let target = $(event.target)
                        let name = target.attr('name')

                        setTimeout(() => {
                            dispatch(formActions.setInput({
                                key: name,
                                value: target.val()
                            }))
                        }, 1000)

                    }}



                    />
                    <label htmlFor="rsosesu_pdf_posts_pre_page">
                        Posts
                    </label>

                </div>


            </div>
        </div>


    </div>


</div>

}
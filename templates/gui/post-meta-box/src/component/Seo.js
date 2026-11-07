import { faInfoCircle } from "@fortawesome/free-solid-svg-icons"
import { useState } from "react"
import { useSelector } from "react-redux"
import useIsMobile from "../hook/useIsMobile"
import InfoIcon from './InfoIcon'

export default function Seo(props) {

    let metaData = useSelector((state) => state.metaData.metaData)
    let title = metaData.title
    let keywords = metaData.keywords
    let description = metaData.description
    const [descriptionLength, setDescriptionLength] = useState((description || '').length)

    const {isMobile}=useIsMobile()

    return <div className="tab-pane fade" id="nav-seo" role="tabpanel" aria-labelledby="nav-seo-tab">


        <div className={`card ${!isMobile?'p-5':'p-2'}`}>
            <div className="card-body bg-maryam shadow rounded">
                <table>

                    <tr>
                        <td>
                            <label>SEO Title <InfoIcon withBubble={true} icon={faInfoCircle} title="This optional title is used in the browser and search result title without changing the visible post title." />
                            </label>
                        </td>
                        <td>
                            <input name="title" id="title" type="text" maxLength="70" placeholder="SEO title" defaultValue={title} />
                        </td>
                    </tr>

                    <tr>
                        <td>
                            <label>Keywords <InfoIcon withBubble={true} icon={faInfoCircle} title="These keywords are rendered in the header of the page (must be separate with , ´comma´ )" />
                            
                           </label>
                        </td>
                        <td>
                            <textarea name="keywords" id="keywords" cols="50" rows="5" placeholder="keywords (must be separate with , ´comma´ )" defaultValue={keywords} />
                        </td>
                    </tr>

                    <tr>
                        <td>
                            <label>Description <InfoIcon withBubble={true} icon={faInfoCircle} title="These description are rendered in the header of the page" />
                           
                            </label>
                        </td>
                        <td>
                            <textarea name="description" id="description" cols="50" rows="5" placeholder="description" defaultValue={description} onChange={(event) => setDescriptionLength(event.target.value.length)} />
                            <small className="rsosesu-description-length">{descriptionLength} characters</small>
                        </td>
                    </tr>

                </table>


            </div>


        </div>


    </div>
}

import { faInfoCircle } from "@fortawesome/free-solid-svg-icons"
import { useSelector } from "react-redux"
import useIsMobile from "../hook/useIsMobile"
import InfoIcon from "./InfoIcon"

export default function Sitemap(props) {

    let metaData = useSelector((state) => state.metaData.metaData)

    let disableSitemap = metaData.disable_sitemap

    const {isMobile}=useIsMobile()

    return <div className="tab-pane fade " id="nav-sitemap" role="tabpanel" aria-labelledby="nav-sitemap-tab">
        <div className={`card shadow ${!isMobile?'p-5':'p-2'}`}>
            <div className="card-body bg-maryam shadow rounded">
                <table>
                    <tr>
                        <td>
                            <label>Exclude from Sitemap <InfoIcon withBubble={true} icon={faInfoCircle}  title={"If the checkbox is checked, this post will be excluded from the sitemap."} />
                            
                            </label>
                        </td>
                        <td><input name="disable_sitemap" id="disable_sitemap" type="checkbox" value="1" defaultChecked={disableSitemap} /></td>
                    </tr>

                </table>
            </div>
        </div>
    </div>
}
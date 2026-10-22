import { faInfoCircle } from "@fortawesome/free-solid-svg-icons";
import { useSelector } from "react-redux";
import InfoIcon from "./InfoIcon";

export default function Indexing(props) {

    let metaData = useSelector((state) => state.metaData.metaData)
    let disableIndexnow = metaData.disable_indexnow
    let disableGoogleIndexing = metaData.disable_google_indexing
    return <div className="tab-pane fade" id="nav-indexing" role="tabpanel" aria-labelledby="nav-indexing-tab">

        <div className="card  p-5">
            <div className="card-body bg-maryam shadow rounded">
                <table>
                    <tr>
                        <td>
                            <label>Disable IndexNow <InfoIcon withBubble={true} icon={faInfoCircle} title="If the checkbox is checked, this post will be excluded from IndexNow."  />
                            
                            </label>
                        </td>
                        <td>
                            <input name="disable_indexnow" id="disable_indexnow" type="checkbox" value="1" defaultChecked={disableIndexnow} />
                        </td>
                    </tr>

                    <tr>

                        <td>
                            <label>Disable Google Indexing <InfoIcon withBubble={true} icon={faInfoCircle} title="If the checkbox is checked, this post will be excluded from Google Indexing." />
                           
                            </label>
                        </td>
                        <td>
                            <input name="disable_google_indexing" id="disable_google_indexing" type="checkbox" defaultChecked={disableGoogleIndexing} value="1" />
                        </td>
                    </tr>

                </table>
            </div>
        </div>


    </div>
}
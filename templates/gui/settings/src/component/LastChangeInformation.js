import { useSelector } from 'react-redux';
import useIsMobile from '../hook/useIsMobile';
import useVariable from '../hook/useVariable';


export default function LastChangeInformation(props) {

    let option = useSelector((state) => state.option.option) || {}
    let constants = useSelector((state) => state.constants.constants)
    let settings = useSelector((state) => state.settings.settings)

    const { variableValue } = useVariable()



    let lastChange = variableValue(option.rsosesu_last_change)

    let user = lastChange && typeof lastChange === 'object' ? variableValue(lastChange.user) : null
    let safeUser = user && typeof user === 'object' ? user : null

    let date = safeUser ? variableValue(lastChange.date) : null
    let type = safeUser ? variableValue(lastChange.type) : null
    let displayName = safeUser ? variableValue(safeUser.data?.display_name) : null
    let roles = safeUser && Array.isArray(safeUser.roles) ? safeUser.roles : []
    let id = safeUser ? variableValue(safeUser.ID) : null

    
const {isMobile}=useIsMobile()


    return <div className="tab-pane fade" id="nav-last-change" role="tabpanel" aria-labelledby="nav-last-change-tab">

        <div className={`${isMobile ? 'container':'grid-container-3-col'}`}>
            <div className="card shadow p-3  bg-white rounded">
                <div className="card-body">


                    <p>
                        <strong>Date: </strong>{date}
                    </p>
                    <p>
                        <strong>Type: </strong>{type}
                    </p>
                    <p>
                        <strong>UserName: </strong>{displayName}
                    </p>
                    <p>
                        <strong>UserID: </strong>{id}
                    </p>

                    <div>
                        <strong>UserRoles: </strong>

                        {roles.length > 0 && <ul style={{listStyle:'none'}} >{roles.map((item,index) => {
                    
                            return <li key={index} >{item}</li>

                        })}</ul>}



                    </div>

                </div>
            </div>

        </div>
    </div>
}
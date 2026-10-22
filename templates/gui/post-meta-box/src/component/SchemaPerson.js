
import { faFacebookF, faGithubSquare, faInstagram, faLinkedin, faTwitter, faYoutube } from '@fortawesome/free-brands-svg-icons'
import { faChain, faHashtag, faInfoCircle, faMinusCircle, faPlusCircle } from "@fortawesome/free-solid-svg-icons"
import { Fragment, useState } from "react"
import { useSelector } from "react-redux"
import useIsMobile from "../hook/useIsMobile"
import useVariable from "../hook/useVariable"
import InfoIcon from "./InfoIcon"

export default function SchemaPerson(props) {
    let metaData = useSelector((state) => state.metaData.metaData)
    const { variableValue } = useVariable()

    const [person, setPerson] = useState(variableValue(metaData.person, []))

    const { isMobile } = useIsMobile()

    const addSchemaPerson = (e) => {
        let update = person.length !== 0 ? [...person] : []

        setPerson(() => {
            update.push({})
            return update
        })

    }



    return <div className="tab-pane fade" id="nav-schema-person" role="tabpanel" aria-labelledby="nav-schema-person-tab">

        <div className="card shadow p-3  bg-white rounded">
            <div className="card-body">
                <table>
                    {isMobile &&
                        <tr>
                            <td className="schema-person-container">

                                {person.map((item, index) => {
                                    return <SchemaPersonAbstract key={index} index={index} person={item} />
                                })}

                            </td>
                        </tr>
                    }

                    <tr>

                        <td>
                            <label>Add Person to Schema: <InfoIcon withBubble={true} icon={faInfoCircle} title="add person to schema" /></label>
                            {" "}<button type="button" name="schema-add-abstract-btn" data-type="person" className="btn btn-secondary" onClick={addSchemaPerson} >
                                <InfoIcon icon={faPlusCircle} className="no-bubble" />
                            </button>
                        </td>

                        {!isMobile &&
                            <td className="schema-person-container">

                                {person.map((item, index) => {
                                    return <SchemaPersonAbstract key={index} index={index} person={item} />
                                })}

                            </td>
                        }
                    </tr>
                </table>

            </div>
        </div>
    </div>
}


const SchemaPersonAbstract = (props) => {

    const { person, index } = props
    const [componentMount, setComponentMount] = useState(true)
    const [socialMediaMount, setSocialMediaMount] = useState(Boolean(person && person.social_media))

    let hasSocialMedia = person && person.social_media !== undefined

    let facebook = hasSocialMedia && person.social_media.facebook !== undefined ? person.social_media.facebook : false
    let twitter = hasSocialMedia && person.social_media.twitter !== undefined ? person.social_media.twitter : false
    let instagram = hasSocialMedia && person.social_media.instagram !== undefined ? person.social_media.instagram : false
    let youtube = hasSocialMedia && person.social_media.youtube !== undefined ? person.social_media.youtube : false
    let linkedin = hasSocialMedia && person.social_media.linkedin !== undefined ? person.social_media.linkedin : false
    let github = hasSocialMedia && person.social_media.github !== undefined ? person.social_media.github : false
    let website = hasSocialMedia && person.social_media.website !== undefined ? person.social_media.website : false

    const { isMobile } = useIsMobile()

    const removeSchemaPerson = (e) => {
        setComponentMount(false)

    }


    if (!componentMount) {
        return <Fragment></Fragment>
    }

    return <div className={`schema-person-abstract mb-10 bg-maryam shadow ${!isMobile ? 'p-5' : 'p-2'} rounded`}  >
        <div className="mb-10">
            <table>
                <tr>
                    <td>
                        <label>Name: </label>
                    </td>
                    <td>
                        <input name={`person[${index}][name]`} type="text" placeholder="person name" defaultValue={person.name} />
                    </td>
                    {!isMobile &&
                    <Fragment>
                    <td>
                        <label>Url: </label>
                    </td>
                    <td>
                        <input name={`person[${index}][url]`} type="text" placeholder="person url" defaultValue={person.url} />
                    </td>
                    </Fragment>
                    }
                </tr>
                {isMobile &&
                <tr>
                <td>
                        <label>Url: </label>
                    </td>
                    <td>
                        <input name={`person[${index}][url]`} type="text" placeholder="person url" defaultValue={person.url} />
                    </td>
                </tr>
                }
                <tr>
                    <td>
                        <label>
                            PictureUrl:
                        </label>
                    </td>
                    <td>
                        <input name={`person[${index}][picture_url]`} type="text" placeholder="picture url" defaultValue={person.picture_url} />
                    </td>
                    {!isMobile &&
                    <Fragment>
                    <td>
                        <label>JobTitle: </label>
                    </td>
                    <td>
                        <input name={`person[${index}][job_title]`} type="text" placeholder="job title" defaultValue={person.job_title} />
                    </td>
                    </Fragment>
                    }
                </tr>
                {isMobile && 
                <tr>
                <td>
                        <label>JobTitle: </label>
                    </td>
                    <td>
                        <input name={`person[${index}][job_title]`} type="text" placeholder="job title" defaultValue={person.job_title} />
                    </td>
                </tr>
                }
                <tr>
                    <td>
                        <label>Company: </label>
                    </td>
                    <td>
                        <input name={`person[${index}][company]`} type="text" placeholder="company" defaultValue={person.company} />
                    </td>
                    {!isMobile &&
                        <td>
                        <button type="button" name="schema-remove-abstract-btn" data-type="person" className="btn btn-secondary" onClick={removeSchemaPerson} >
                            <InfoIcon icon={faMinusCircle} className="no-bubble" /></button>
                    </td>
                    }
                </tr>
                {isMobile && 
                <tr>
                <td><label>Remove person: </label></td>
                <td>
                        <button type="button" name="schema-remove-abstract-btn" data-type="person" className="btn btn-secondary" onClick={removeSchemaPerson} >
                            <InfoIcon icon={faMinusCircle} className="no-bubble" /></button>
                    </td>
                </tr>
                }
                <tr>

                    <td>
                        <label>SocialMediaProfiles: </label>
                    </td>
                    <td>
                        <button type="button" className="btn btn-secondary" onClick={() => {
                            setSocialMediaMount(!socialMediaMount)
                        }} ><InfoIcon  icon={faHashtag} title="add social media profiles" /></button>
                    </td>



                </tr>
                {socialMediaMount && 

                 <SocialMedia

                 index={index}
                 facebook={facebook}
                 instagram={instagram}
                 website={website}
                 linkedin={linkedin}
                 youtube={youtube}
                 twitter={twitter}
                 github={github}
                 
             />
                
                }
               
            </table>

        </div>

    </div>


}


const SocialMedia = (props) => {

    const { index, facebook, twitter, youtube, github, instagram, linkedin, website } = props


    return <Fragment >

        <tr>
            <td><label><InfoIcon icon={faFacebookF} /> Facebook</label></td>
            <td>
                <input placeholder="facebook profile url" type="text" name={`person[${index}][social_media][facebook]`} defaultValue={facebook ? facebook : ''} />



            </td>
        </tr>
        <tr>
            <td><label><InfoIcon icon={faTwitter} /> Twitter</label></td>
            <td>
                <input placeholder="twitter profile url" type="text" name={`person[${index}][social_media][twitter]`} defaultValue={twitter ? twitter : ''} />


            </td>
        </tr>
        <tr>
            <td><label><InfoIcon icon={faInstagram} /> Instagram</label></td>
            <td>
                <input placeholder="instagram profile url" type="text" name={`person[${index}][social_media][instagram]`} defaultValue={instagram ? instagram : ''} />


            </td>
        </tr>
        <tr>
            <td> <label><InfoIcon icon={faYoutube} /> Youtube</label></td>
            <td>

                <input placeholder="youtube profile url" type="text" name={`person[${index}][social_media][youtube]`} defaultValue={youtube ? youtube : ''} />


            </td>
        </tr>
        <tr>
            <td><label><InfoIcon icon={faLinkedin} /> Linkedin</label></td>
            <td>
                <input placeholder="linkedin profile url" type="text" name={`person[${index}][social_media][linkedin]`} defaultValue={linkedin ? linkedin : ''} />


            </td>
        </tr>
        <tr>
            <td><label><InfoIcon icon={faGithubSquare} /> Github</label></td>
            <td>
                <input placeholder="github profile url" type="text" name={`person[${index}][social_media][github]`} defaultValue={github ? github : ''} />

            </td>
        </tr>
        <tr>
            <td><label><InfoIcon icon={faChain} /> Website</label></td>
            <td>
                <input placeholder="your website url" type="text" name={`person[${index}][social_media][website]`} defaultValue={website ? website : ''} />

            </td>
        </tr>

    </Fragment>
}
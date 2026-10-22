import { faInfoCircle, faMinusCircle, faPlusCircle } from "@fortawesome/free-solid-svg-icons"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { Fragment, useState } from "react"
import { useSelector } from "react-redux"

import useIsMobile from "../hook/useIsMobile"
import useVariable from "../hook/useVariable"
import InfoIcon from "./InfoIcon"



export default function SchemaArticle(props) {

    let metaData = useSelector((state) => state.metaData.metaData) || {}

    const { variableValue } = useVariable()

    const [article, setArticle] = useState(Array.isArray(metaData.article) ? metaData.article : [])

    const { isMobile } = useIsMobile()


    return <div className="tab-pane fade " id="nav-schema-article" role="tabpanel" aria-labelledby="nav-schema-article-tab">

        <div className="card shadow p-3  bg-white rounded">
            <div className={`card-body `}>
                <table>
                    {isMobile &&
                        <tr>
                            <td className={`schema-article-container `}  >

                                {article.map((item, index) => {
                                    return <SchemaArticleAbstract key={index} index={index} article={item} />
                                })}


                            </td>
                        </tr>
                    }
                    <tr >
                        <td>
                            <label>Add Product to Schema: <InfoIcon withBubble={true} icon={faInfoCircle} title="add product to schema" /></label>
                            {" "}<button type="button" name="schema-add-abstract-btn" data-type="product" className="btn btn-secondary" onClick={() => {

                                let update = article.length !== 0 ? [...article] : []

                                setArticle(() => {
                                    update.push({})
                                    return update
                                })


                            }} >
                                <InfoIcon icon={faPlusCircle} className="no-bubble" />
                            </button>
                        </td>


                        {!isMobile &&
                            <td className={`schema-product-container`}  >

                                {article.map((item, index) => {
                                    return <SchemaArticleAbstract key={index} index={index} article={item} />
                                })}


                            </td>
                        }
                    </tr>


                </table>
            </div>
        </div>
    </div>
}

const SchemaArticleAbstract = (props) => {

    const { isMobile } = useIsMobile()
    const { index, article: articleValue } = props
    const article = articleValue && typeof articleValue === 'object' ? articleValue : {}
    const [componentMount, setComponentMount] = useState(true)
    const { variableValue } = useVariable()

    let constants = useSelector((state) => state.constants.constants) || {}
    let schemaTypes = constants.SCHEMA_TYPES || {}
    let articleTypes = constants.SCHEMA_ARTICLE_TYPES || {}
    let authorTypes = constants.SCHEMA_AUTHOR_TYPES || {}


    let authorTypeOptions = []
    Object.keys(authorTypes).forEach((key) => {
        let item = authorTypes[key]

        authorTypeOptions.push(<option key={key} value={item}  >{key}</option>)
    })


    let articleTypeOptions = []
    Object.keys(articleTypes).forEach((key) => {

        let item = articleTypes[key]
        articleTypeOptions.push(<option key={key} value={item}  >{key}</option>)
    })


    let schemaTypeOptions = []

    Object.keys(schemaTypes).forEach((key) => {

        let item = schemaTypes[key]

        schemaTypeOptions.push(<option key={key} value={item}  >{key}</option>)
    })


    let type = variableValue(article.type)
    let url = variableValue(article.url)
    let headline = variableValue(article.headline)

    let authorType = variableValue(article.author_type)
    let author = variableValue(article.author)
    let authorUrl = variableValue(article.author_url)
    let publisher = variableValue(article.publisher)
    let publisherLogoUrl = variableValue(article.publisher_logo_url)
    let publishedDate = variableValue(article.published_date)
    let modifiedDate = variableValue(article.modified_date)
    let description = variableValue(article.description)
    const [image, setImage] = useState(Array.isArray(article.image) ? article.image : [])



    if (!componentMount) {
        return <Fragment></Fragment>
    }


    return <div className={`schema-article-abstract mb-10 bg-maryam ${!isMobile ? 'p-5' : 'p-2'} shadow rounded`}>
        <div className="mb-10">
            <table>
                <tr>
                    <td>
                        <label>Article@Type: </label>
                    </td>
                    <td>
                        <select name={`article[${index}][type]`} defaultValue={type} >
                            
                            {articleTypeOptions}
                        </select>
                    </td>
                    {!isMobile &&
                        <Fragment>
                            <td>
                                <label>ArticleUrl: </label>
                            </td>
                            <td>
                                <input name={`article[${index}][url]`} type="url" placeholder="article url" defaultValue={url} />
                            </td>
                        </Fragment>
                    }
                </tr>
                {isMobile &&
                    <tr>

                        <td>
                            <label>ArticleUrl: </label>
                        </td>
                        <td>
                            <input name={`article[${index}][url]`} type="url" placeholder="article url" defaultValue={url} />
                        </td>

                    </tr>
                }
                <tr>
                    <td>
                        <label>ArticleHeadline: </label>
                    </td>
                    <td>
                        <input name={`article[${index}][headline]`} type="text" placeholder="article headline" defaultValue={headline} />
                    </td>
                    {!isMobile &&
                        <Fragment>
                            <td>
                                <label>ArticleDescription: </label>
                            </td>
                            <td>
                                <textarea name={`article[${index}][description]`} placeholder="article description" defaultValue={description} />
                            </td>
                        </Fragment>

                    }
                </tr>

                {isMobile &&

                    <tr>
                        <td>
                            <label>ArticleDescription: </label>
                        </td>
                        <td>
                            <textarea name={`article[${index}][description]`} placeholder="article description" defaultValue={description} />
                        </td>
                    </tr>
                }
                {image.map((item, key) => {

                    return <ArticleImage image={item} key={key} imageIndex={key} index={index} />
                })}
                <tr>
                    {!isMobile &&

                        <td>
                            <label>Add Article Image: <InfoIcon withBubble={true} icon={faInfoCircle} title="add article image" /></label>
                            {" "}<button type="button" name="schema-add-abstract-btn" data-type="article_image" className="btn btn-secondary" onClick={() => {
                                let update = image.length !== 0 ? [...image] : []

                                setImage(() => {
                                    update.push({})
                                    return update
                                })
                            }} >
                                <FontAwesomeIcon icon={faPlusCircle} className="no-bubble" />
                            </button>

                        </td>

                    }


                    {isMobile &&

                        <Fragment>
                            <td>
                                <label>Add Article Image: <InfoIcon withBubble={true} icon={faInfoCircle} title="add article image" /></label>


                            </td>
                            <td>
                                <button type="button" name="schema-add-abstract-btn" data-type="article_image" className="btn btn-secondary" onClick={() => {
                                    let update = image.length !== 0 ? [...image] : []

                                    setImage(() => {
                                        update.push({})
                                        return update
                                    })
                                }} >
                                    <InfoIcon icon={faPlusCircle} className="no-bubble" />
                                </button>
                            </td>
                        </Fragment>

                    }
                </tr>
                <tr>
                    <td>
                        <label>Author@Type: </label>
                    </td>
                    <td>
                        <select name={`article[${index}][author_type]`} defaultValue={authorType}>
                            <option value={''} >Author@type</option>
                            {authorTypeOptions}
                        </select>
                    </td>
                    {!isMobile &&
                        <Fragment>
                            <td>
                                <label>
                                    Author:
                                </label>
                            </td>
                            <td>
                                <input name={`article[${index}][author]`} type="text" placeholder="article auhtor" defaultValue={author} />

                            </td>
                        </Fragment>
                    }
                </tr>
                {isMobile &&
                    <tr>
                        <td>
                            <label>
                                Author:
                            </label>
                        </td>
                        <td>
                            <input name={`article[${index}][author]`} type="text" placeholder="article auhtor" defaultValue={author} />

                        </td>
                    </tr>
                }
                <tr>
                    <td>
                        <label>AuthorUrl: </label>
                    </td>
                    <td>
                        <input name={`article[${index}][author_url]`} type="url" placeholder="auhtor url" defaultValue={authorUrl} />
                    </td>
                    {!isMobile &&
                        <Fragment>
                            <td>
                                <label>
                                    Publisher:
                                </label>
                            </td>
                            <td>
                                <input name={`article[${index}][publisher]`} type="text" placeholder="article publisher" defaultValue={publisher} />
                            </td>
                        </Fragment>
                    }

                </tr>
                {isMobile &&
                    <tr>
                        <td>
                            <label>
                                Publisher:
                            </label>
                        </td>
                        <td>
                            <input name={`article[${index}][publisher]`} type="text" placeholder="article publisher" defaultValue={publisher} />
                        </td>
                    </tr>
                }
                <tr>
                    <td>
                        <label>
                            PublisherLogoUrl:
                        </label>
                    </td>
                    <td>
                        <input name={`article[${index}][publisher_logo_url]`} type="url" placeholder="publisher logo url" defaultValue={publisherLogoUrl} />
                    </td>
                </tr>
                <tr>
                    <td>
                        <label>
                            PublishedDate:
                        </label>
                    </td>
                    <td>
                        <input name={`article[${index}][published_date]`} type="datetime-local" placeholder="published date" defaultValue={publishedDate} />
                    </td>

                    {!isMobile &&
                        <Fragment>
                            <td>
                                <label>
                                    ModifiedDate:
                                </label>
                            </td>
                            <td>
                                <input name={`article[${index}][modified_date]`} type="datetime-local" placeholder="modified date" defaultValue={modifiedDate} />
                            </td>
                        </Fragment>
                    }


                </tr>
                {isMobile &&
                    <tr>
                        <td>
                            <label>
                                ModifiedDate:
                            </label>
                        </td>
                        <td>
                            <input name={`article[${index}][modified_date]`} type="datetime-local" placeholder="modified date" defaultValue={modifiedDate} />
                        </td>
                    </tr>
                }
                <tr>
                    <td>
                        <label>Remove Article: </label>
                    </td>
                    <td>
                        <button type="button" name="schema-remove-abstract-btn" data-type="article" className="btn btn-secondary"
                            onClick={() => {
                                setComponentMount(false)
                            }} ><InfoIcon icon={faMinusCircle} className="no-bubble" />
                        </button>
                    </td>

                </tr>

            </table>
        </div>
    </div>
}


const ArticleImage = (props) => {

    const { index, imageIndex, image: imageValue } = props
    const image = imageValue && typeof imageValue === 'object' ? imageValue : {}
    const { variableValue } = useVariable()
    const [componentMount, setComponentMount] = useState(true)


    let url = variableValue(image.url)
    const { isMobile } = useIsMobile()

    if (!componentMount) {
        return <Fragment></Fragment>
    }

    return <Fragment>
        <tr>
            <td>
                <label>ImageUrl: </label>
            </td>
            <td>
                <input name={`article[${index}][image][${imageIndex}][url]`} type="url" placeholder="url" defaultValue={url} />
            </td>

            {!isMobile &&
                <td>
                    <button type="button" name="schema-remove-abstract-btn" data-type="article_image" className="btn btn-secondary"
                        onClick={() => {
                            setComponentMount(false)
                        }} ><InfoIcon icon={faMinusCircle} className="no-bubble" />
                    </button>
                </td>
            }
        </tr>
        {isMobile &&

            <tr>
            <td>
                <label>Remove image: </label>
            </td>
                <td>
                    <button type="button" name="schema-remove-abstract-btn" data-type="article_image" className="btn btn-secondary"
                        onClick={() => {
                            setComponentMount(false)
                        }} ><InfoIcon icon={faMinusCircle} className="no-bubble" />
                    </button>
                </td>
            </tr>
        }
    </Fragment>


}


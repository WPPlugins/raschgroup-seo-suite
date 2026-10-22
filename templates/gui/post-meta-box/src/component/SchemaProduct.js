import { faFingerprint, faInfoCircle, faMinusCircle, faPlusCircle } from "@fortawesome/free-solid-svg-icons"
import { Fragment, useState } from "react"
import { useSelector } from "react-redux"
import useIsMobile from "../hook/useIsMobile"
import useVariable from "../hook/useVariable"
import InfoIcon from "./InfoIcon"



export default function SchemaProduct(props) {

    let metaData = useSelector((state) => state.metaData.metaData) || {}

    const { variableValue } = useVariable()

    const [product, setProduct] = useState(Array.isArray(metaData.product) ? metaData.product : [])

    const { isMobile } = useIsMobile()

    const addSchemaProduct = (e) => {
        let update = product.length !== 0 ? [...product] : []

        setProduct(() => {
            update.push({})
            return update
        })

    }



    return <div className="tab-pane fade " id="nav-schema-product" role="tabpanel" aria-labelledby="nav-schema-product-tab">

        <div className="card shadow p-3  bg-white rounded">
            <div className="card-body ">
                <table>
                    {isMobile &&
                        <tr>
                            <td className="schema-product-container">

                                {product.map((item, index) => {
                                    return <SchemaProductAbstract key={index} index={index} product={item} />
                                })}


                            </td>
                        </tr>
                    }
                    <tr>
                        <td>
                            <label>Add Product to Schema: <InfoIcon withBubble={true} icon={faInfoCircle} title="add product to schema" /></label>
                            {" "}<button type="button" name="schema-add-abstract-btn" data-type="product" className="btn btn-secondary" onClick={addSchemaProduct} >
                                <InfoIcon icon={faPlusCircle} className="no-bubble" />
                            </button>
                        </td>


                        {!isMobile &&

                            <td className="schema-product-container">

                                {product.map((item, index) => {
                                    return <SchemaProductAbstract key={index} index={index} product={item} />
                                })}


                            </td>
                        }
                    </tr>

                </table>

            </div>

        </div>

    </div>
}


const SchemaProductAbstract = (props) => {
    const { index, product: productValue } = props
    const product = productValue && typeof productValue === 'object' ? productValue : {}
    const [componentMount, setComponentMount] = useState(true)
    const { variableValue, variableMapping } = useVariable()
    const [identificationMount, setIdentificationMount] = useState(Boolean(product.identification_properties))
    const [aggregateMount, setAggregateMount] = useState(product.offer_type === 'AggregateOffer')
    const [offerMount, setOfferMount] = useState(product.offer_type === 'Offer')


    const [review, setReview] = useState(Array.isArray(product.review) ? product.review : [])

    let name = variableValue(product.name)
    let imageUrl = variableValue(product.image_url)
    let brand = variableValue(product.brand)
    let description = variableValue(product.description)
    let offerType = variableValue(product.offer_type)

    let aggregateRatingValue = variableValue(product.aggregate_rating_value)
    let numberRating = variableValue(product.number_rating)
    let highestValue = variableValue(product.highest_value)
    let lowestValue = variableValue(product.lowest_value)
    let identificationProperties = variableValue(product.identification_properties)


    let constants = useSelector((state) => state.constants.constants) || {}

    let PRODUCT_OFFER_TYPES = constants.PRODUCT_OFFER_TYPES || {}

    const { isMobile } = useIsMobile()

    let offerTypeOptions = []

    variableMapping(PRODUCT_OFFER_TYPES, (key) => {
        let item = PRODUCT_OFFER_TYPES[key]
        offerTypeOptions.push(<option key={key} value={item} >{key}</option>)
    })




    const addSchemaReview = () => {
        let update = review.length !== 0 ? [...review] : []

        setReview(() => {
            update.push({})
            return update
        })

    }

    const removeSchemaProduct = () => {
        setComponentMount(false)
    }

    if (!componentMount) {
        return <Fragment></Fragment>
    }



    return <div className={`schema-product-abstract mb-10 bg-maryam shadow ${!isMobile ? 'p-5' : 'p-2'} rounded`}>
        <div className="mb-10">

            <table>
                <tr  >
                    <td><label>Name: </label></td>
                    <td><input name={`product[${index}][name]`} type="text" placeholder="name" defaultValue={name} /></td>
                    {!isMobile &&
                        <Fragment>
                            <td><label>ImageUrl: </label></td>
                            <td><input type="text" name={`product[${index}][image_url]`} placeholder="image url" defaultValue={imageUrl} /></td>
                        </Fragment>
                    }
                </tr>
                {isMobile &&
                    <tr>
                        <td><label>ImageUrl: </label></td>
                        <td><input type="text" name={`product[${index}][image_url]`} placeholder="image url" defaultValue={imageUrl} /></td>
                    </tr>
                }

                <tr  >
                    <td><label>Brand: </label></td>
                    <td><input name={`product[${index}][brand]`} type="text" placeholder="brand" defaultValue={brand} /></td>
                    {!isMobile &&
                        <Fragment>
                            <td><label>ProductDescription: </label></td>
                            <td><textarea name={`product[${index}][description]`} placeholder="description" defaultValue={description} /></td>
                        </Fragment>
                    }
                </tr>
                {isMobile &&
                    <tr>
                        <td><label>ProductDescription: </label></td>
                        <td><textarea name={`product[${index}][description]`} placeholder="description" defaultValue={description} /></td>
                    </tr>
                }
                <tr>
                    <td>
                        <label>IdentificationProperties:  <button type="button" className="btn btn-secondary" onClick={() => {
                            setIdentificationMount(!identificationMount)
                        }} ><InfoIcon  icon={faFingerprint} title="add identification properties" /></button></label>
                    </td>

                    
                    
                </tr>
               {identificationMount && 
               
               <IdentificationProperties identification={identificationProperties} index={index}  />
               }

                <tr>
                    <td><label>Offer@Type: </label></td>
                    <td>
                        <select name={`product[${index}][offer_type]`} defaultValue={offerType} onChange={(event) => {
                            let value = event.target.value
                            setAggregateMount(false)
                            setOfferMount(false)

                            switch (value) {
                                case 'AggregateOffer':
                                    setAggregateMount(true)
                                    break
                                case 'Offer':
                                    setOfferMount(true)
                                    break

                                default:
                                    setAggregateMount(false)
                                    setOfferMount(false)
                            }
                        }}  >
                            <option value={''} >None</option>
                            {offerTypeOptions}
                        </select>
                    </td>

                </tr>
                {aggregateMount && <OfferTypeAggregate index={index} product={product} />}
                {offerMount && <OfferTypeOffer index={index} product={product} />}
                <tr>
                    <td>
                        <label>AggregateRatingValue: </label>
                    </td>
                    <td>
                        <input name={`product[${index}][aggregate_rating_value]`} type="text" placeholder="aggregate rating value" defaultValue={aggregateRatingValue} />
                    </td>
                    {!isMobile &&
                        <Fragment>
                            <td>
                                <label>NumberOfRating: </label>
                            </td>
                            <td>
                                <input name={`product[${index}][number_rating]`} type="text" placeholder="number of rating" defaultValue={numberRating} />
                            </td>
                        </Fragment>
                    }

                </tr>
                {isMobile &&
                    <tr>
                        <td>
                            <label>NumberOfRating: </label>
                        </td>
                        <td>
                            <input name={`product[${index}][number_rating]`} type="text" placeholder="number of rating" defaultValue={numberRating} />
                        </td>
                    </tr>
                }
                <tr>
                    <td>
                        <label>HighestValueAllowed: </label>
                    </td>
                    <td>
                        <input name={`product[${index}][highest_value]`} type="text" placeholder="highest value allowed" defaultValue={highestValue} />
                    </td>

                    {!isMobile &&
                        <Fragment>
                            <td>
                                <label>LowestValueAllowed: </label>
                            </td>
                            <td>
                                <input name={`product[${index}][lowest_value]`} type="text" placeholder="lowest value allowed" defaultValue={lowestValue} />
                            </td>
                        </Fragment>
                    }
                </tr>
                {isMobile &&
                    <tr>
                        <td>
                            <label>LowestValueAllowed: </label>
                        </td>
                        <td>
                            <input name={`product[${index}][lowest_value]`} type="text" placeholder="lowest value allowed" defaultValue={lowestValue} />
                        </td>
                    </tr>
                }

                {isMobile &&
                    <Fragment>
                        {review.map((item, reviewIndex) => {
                            return <SchemaProductReview key={reviewIndex} index={index} review={item} reviewIndex={reviewIndex} />
                        })}
                    </Fragment>
                }
                <tr>
                    <td>
                        <label>Add Review: <InfoIcon withBubble={true} icon={faInfoCircle} title="add review to product" /></label>
                        {" "}<button type="button" name="schema-add-abstract-btn" data-type="review" className="btn btn-secondary" onClick={addSchemaReview} >
                            <InfoIcon icon={faPlusCircle} className="no-bubble" />
                        </button>
                    </td>

                </tr>

                {!isMobile &&
                    <Fragment>
                        {review.map((item, reviewIndex) => {
                            return <SchemaProductReview key={reviewIndex} index={index} review={item} reviewIndex={reviewIndex} />
                        })}
                    </Fragment>
                }


                <tr>
                    <td>
                        <label>Remove Prodcut: </label>
                    </td>
                    <td>
                        <button type="button" name="schema-remove-abstract-btn" data-type="product" className="btn btn-secondary"
                            onClick={removeSchemaProduct} ><InfoIcon icon={faMinusCircle} className="no-bubble" />
                        </button>
                    </td>
                </tr>


            </table>
        </div>
    </div>
}


const OfferTypeAggregate = (props) => {
    const { index, product: productValue } = props
    const product = productValue && typeof productValue === 'object' ? productValue : {}
    const { variableValue, variableMapping } = useVariable()

    let constants = useSelector((state) => state.constants.constants) || {}

    let SCHEMA_EVENT_CURRENCY = constants.SCHEMA_EVENT_CURRENCY || {}

    let hatAggregateOffer = variableValue(product.offer)

    let url = hatAggregateOffer ? variableValue(product.offer.url) : null
    let currency = hatAggregateOffer ? variableValue(product.offer.currency) : null
    let lowestPrice = hatAggregateOffer ? variableValue(product.offer.low_price, product.offer.lowe_price) : null
    let heightestPrice = hatAggregateOffer ? variableValue(product.offer.high_price) : null
    let numberOffer = hatAggregateOffer ? variableValue(product.offer.number_offer) : null

    const { isMobile } = useIsMobile()

    let currencyOptions = []

    variableMapping(SCHEMA_EVENT_CURRENCY, (key) => {
        let item = SCHEMA_EVENT_CURRENCY[key]

        currencyOptions.push(<option key={key} value={key} >{item}</option>)
    })

    return <Fragment>
        <tr>
            <td>
                <label>Url: </label>
            </td>
            <td>
                <input name={`product[${index}][offer][url]`} type="text" placeholder="url" defaultValue={url} />
            </td>
            {!isMobile &&
                <Fragment>
                    <td>
                        <label>Price Currency: </label>
                    </td>
                    <td>
                        <select name={`product[${index}][offer][currency]`} defaultValue={currency} >
                            <option value={''} >Currency</option>

                            {currencyOptions}
                        </select>

                    </td>
                </Fragment>
            }

        </tr>
        {isMobile &&
            <tr>
                <td>
                    <label>Price Currency: </label>
                </td>
                <td>
                    <select name={`product[${index}][offer][currency]`} defaultValue={currency} >
                        <option value={''} >Currency</option>

                        {currencyOptions}
                    </select>

                </td>
            </tr>
        }
        <tr>
            <td>
                <label>LowePrice: </label>
            </td>
            <td>
                <input name={`product[${index}][offer][low_price]`} type="text" placeholder="low price" defaultValue={lowestPrice} />
            </td>
            {!isMobile &&
                <Fragment>
                    <td>
                        <label>HighPrice: </label>
                    </td>
                    <td>
                        <input name={`product[${index}][offer][high_price]`} type="text" placeholder="high price" defaultValue={heightestPrice} />

                    </td>
                </Fragment>
            }
        </tr>
        {isMobile &&
            <tr>
                <td>
                    <label>HighPrice: </label>
                </td>
                <td>
                    <input name={`product[${index}][offer][high_price]`} type="text" placeholder="high price" defaultValue={heightestPrice} />

                </td>
            </tr>
        }
        <tr>
            <td><label>NumberOfOffers: </label></td>
            <td>
                <input name={`product[${index}][offer][number_offer]`} type="text" placeholder="number of offers" defaultValue={numberOffer} />
            </td>
        </tr>

    </Fragment>
}

const OfferTypeOffer = (props) => {
    const { index, product: productValue } = props
    const product = productValue && typeof productValue === 'object' ? productValue : {}
    const { variableValue } = useVariable()
    let hasOffer = variableValue(product.offer)
    let validateDuration = hasOffer ? variableValue(product.offer.validate_duration) : null
    let availability = hasOffer ? variableValue(product.offer.availability) : null
    let itemCondition = hasOffer ? variableValue(product.offer.item_condition) : null
    let url = hasOffer ? variableValue(product.offer.url) : null
    let currency = hasOffer ? variableValue(product.offer.currency) : null
    let price = hasOffer ? variableValue(product.offer.price) : null


    let constants = useSelector((state) => state.constants.constants) || {}

    let PRODUCT_AVAILABILITY = constants.PRODUCT_AVAILABILITY || {}
    let PRODUCT_CONDITION = constants.PRODUCT_CONDITION || {}
    let SCHEMA_EVENT_CURRENCY = constants.SCHEMA_EVENT_CURRENCY || {}

    const { isMobile } = useIsMobile()

    let conditionOptions = []

    Object.keys(PRODUCT_CONDITION).forEach((key) => {
        let item = PRODUCT_CONDITION[key]
        conditionOptions.push(<option key={key} value={item} >{key}</option>)
    })

    let availabilityOptions = []

    Object.keys(PRODUCT_AVAILABILITY).forEach((key) => {
        let item = PRODUCT_AVAILABILITY[key]

        availabilityOptions.push(<option key={key} value={item} >{key}</option>)
    })

    let currencyOptions = []

    Object.keys(SCHEMA_EVENT_CURRENCY).forEach((key) => {
        let item = SCHEMA_EVENT_CURRENCY[key]

        currencyOptions.push(<option key={key} value={key} >{item}</option>)
    })




    return <Fragment>
        <tr>
            <td>
                <label>Url: </label>
            </td>
            <td>
                <input name={`product[${index}][offer][url]`} type="text" placeholder="url" defaultValue={url} />
            </td>
            {!isMobile &&
                <Fragment>
                    <td>
                        <label>Price Currency: </label>
                    </td>
                    <td>
                        <select name={`product[${index}][offer][currency]`} defaultValue={currency} >
                            <option value={''} >Currency</option>

                            {currencyOptions}
                        </select>

                    </td>
                </Fragment>
            }

        </tr>

        {isMobile &&
            <tr>
                <td>
                    <label>Price Currency: </label>
                </td>
                <td>
                    <select name={`product[${index}][offer][currency]`} defaultValue={currency} >
                        <option value={''} >Currency</option>

                        {currencyOptions}
                    </select>

                </td>
            </tr>
        }
        <tr>
            <td>
                <label>Price: </label>
            </td>
            <td>
                <input name={`product[${index}][offer][price]`} type="text" placeholder="price" defaultValue={price} />
            </td>

            {!isMobile &&
                <Fragment>
                    <td>
                        <label>PriceValidUntil: </label>

                    </td>
                    <td>
                        <input name={`product[${index}][offer][validate_duration]`} type="datetime-local" placeholder="price validation until" defaultValue={validateDuration} />
                    </td>
                </Fragment>
            }
        </tr>
        {isMobile &&
            <tr>
                <td>
                    <label>PriceValidUntil: </label>

                </td>
                <td>
                    <input name={`product[${index}][offer][validate_duration]`} type="datetime-local" placeholder="price validation until" defaultValue={validateDuration} />
                </td>
            </tr>
        }
        <tr>
            <td>
                <label>Availability: </label>
            </td>
            <td>
                <select name={`product[${index}][offer][availability]`} defaultValue={availability} >
                    <option value={''} >Availability</option>
                    {availabilityOptions}
                </select>
            </td>
            {!isMobile &&
                <Fragment>
                    <td>
                        <label>itemCondition: </label>
                    </td>
                    <td>
                        <select name={`product[${index}][offer][item_condition]`} defaultValue={itemCondition} >
                            <option value={''} >Item condition</option>
                            {conditionOptions}
                        </select>
                    </td>
                </Fragment>
            }
        </tr>
        {isMobile &&
            <tr>
                <td>
                    <label>itemCondition: </label>
                </td>
                <td>
                    <select name={`product[${index}][offer][item_condition]`} defaultValue={itemCondition} >
                        <option value={''} >Item condition</option>
                        {conditionOptions}
                    </select>
                </td>
            </tr>
        }
    </Fragment>
}

const IdentificationProperties = (props) => {

    const { identification, index } = props

    let constants = useSelector((state) => state.constants.constants) || {}

    let PRODUCT_IDENTIFICATION_PROPERTIES = constants.PRODUCT_IDENTIFICATION_PROPERTIES || {}

    const { variableValue, variableMapping } = useVariable()

    const { isMobile } = useIsMobile()

    let identificationOptions = []

    

    variableMapping(PRODUCT_IDENTIFICATION_PROPERTIES, (key) => {

        identificationOptions.push(<tr key={key} >
            <td>
                <label>{PRODUCT_IDENTIFICATION_PROPERTIES[key]}: </label>
            </td>

            <td>

                <input name={`product[${index}][identification_properties][${PRODUCT_IDENTIFICATION_PROPERTIES[key]}]`}
                    type="text"
                    placeholder={PRODUCT_IDENTIFICATION_PROPERTIES[key]}
                    defaultValue={identification ? variableValue(identification[PRODUCT_IDENTIFICATION_PROPERTIES[key]]) : null} />

            </td>
        </tr>)


    })

   

    return <Fragment>{identificationOptions}</Fragment>
        
   

}

const SchemaProductReview = (props) => {
    const { reviewIndex, index, review: reviewValue } = props
    const review = reviewValue && typeof reviewValue === 'object' ? reviewValue : {}

    const { variableValue } = useVariable()

    const [componentMount, setComponentMount] = useState(true)

    let name = variableValue(review.name)
    let body = variableValue(review.body)
    let rating = variableValue(review.rating)
    let date = variableValue(review.date)
    let author = variableValue(review.author)
    let publisher = variableValue(review.publisher)

    const { isMobile } = useIsMobile()

    if (!componentMount) {
        return <Fragment></Fragment>
    }

    return <Fragment>
        <tr>
            <td>
                <label>ReviewName: </label>
            </td>
            <td>
                <input name={`product[${index}][review][${reviewIndex}][name]`} type="text" defaultValue={name} />
            </td>
            {!isMobile &&
                <Fragment>
                    <td>
                        <label>ReviewBody: </label>
                    </td>
                    <td>
                        <textarea name={`product[${index}][review][${reviewIndex}][body]`} defaultValue={body} />
                    </td>
                </Fragment>
            }
        </tr>
        {isMobile &&
            <tr>
                <td>
                    <label>ReviewBody: </label>
                </td>
                <td>
                    <textarea name={`product[${index}][review][${reviewIndex}][body]`} defaultValue={body} />
                </td>
            </tr>
        }
        <tr>
            <td>
                <label>Rating: </label>
            </td>
            <td>
                <input name={`product[${index}][review][${reviewIndex}][rating]`} type="number" min={0} defaultValue={rating} />
            </td>
            {!isMobile &&
                <Fragment>
                    <td>
                        <label>Date: </label>
                    </td>
                    <td>
                        <input name={`product[${index}][review][${reviewIndex}][date]`} type="datetime-local" defaultValue={date} />
                    </td>
                </Fragment>
            }
        </tr>
        {isMobile &&
            <tr>
                <td>
                    <label>Date: </label>
                </td>
                <td>
                    <input name={`product[${index}][review][${reviewIndex}][date]`} type="datetime-local" defaultValue={date} />
                </td>
            </tr>
        }
        <tr>
            <td>
                <label>Author: </label>
            </td>
            <td>
                <input name={`product[${index}][review][${reviewIndex}][author]`} type="text" defaultValue={author} />
            </td>

            {!isMobile &&
                <Fragment>
                    <td>
                        <label>Publisher: </label>
                    </td>
                    <td>
                        <input name={`product[${index}][review][${reviewIndex}][publisher]`} type="text" defaultValue={publisher} />
                    </td>
                    <td>
                        <button type="button" name="schema-remove-abstract-btn" data-type="review" className="btn btn-secondary"
                            onClick={() => {
                                setComponentMount(false)
                            }} ><InfoIcon icon={faMinusCircle} className="no-bubble" />
                        </button>
                    </td>
                </Fragment>
            }
        </tr>
        {isMobile &&
            <Fragment>
                <tr>
                    <td>
                        <label>Publisher: </label>
                    </td>
                    <td>
                        <input name={`product[${index}][review][${reviewIndex}][publisher]`} type="text" defaultValue={publisher} />
                    </td>

                </tr>
                <tr>
                    <td>
                        <label>Remove review: </label>
                    </td>
                    <td>

                        <button type="button" name="schema-remove-abstract-btn" data-type="review" className="btn btn-secondary"
                            onClick={() => {
                                setComponentMount(false)
                            }} ><InfoIcon icon={faMinusCircle} className="no-bubble" />
                        </button>
                    </td>
                </tr>

            </Fragment>
        }


    </Fragment>
}
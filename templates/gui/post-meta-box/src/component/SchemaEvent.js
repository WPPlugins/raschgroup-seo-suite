import { faInfoCircle, faMinusCircle, faPlusCircle } from "@fortawesome/free-solid-svg-icons"
import { Fragment, useState } from "react"
import { useSelector } from "react-redux"
import useIsMobile from "../hook/useIsMobile"
import useVariable from "../hook/useVariable"
import InfoIcon from './InfoIcon'

 

export default function SchemaEvent(props) {

    let metaData = useSelector((state) => state.metaData.metaData) || {}

    const { variableValue } = useVariable()

    const [event, setEvent] = useState(Array.isArray(metaData.event) ? metaData.event : [])

    const { isMobile } = useIsMobile()

    const addSchemaEvent = (e) => {
        let update = event.length !== 0 ? [...event] : []

        setEvent(() => {
            update.push({})
            return update
        })

    }


    return <div className="tab-pane fade" id="nav-schema-event" role="tabpanel" aria-labelledby="nav-schema-event-tab">


        <div className="card shadow p-3  bg-white rounded">
            <div className="card-body ">
                <table >
                    {isMobile &&
                        <tr>
                            <td className="schema-event-container "   >

                                {event.map((item, index) => {
                                    return <SchemaEventAbstract key={index} index={index} event={item} />
                                })}


                            </td>
                        </tr>
                    }
                    <tr >
                        <td>
                            <label>Add Event to Schema: <InfoIcon withBubble={true} icon={faInfoCircle} title="add event to schema" /></label>
                            {" "}<button type="button" name="schema-add-abstract-btn" data-type="event" className="btn btn-secondary" onClick={addSchemaEvent} >
                                <InfoIcon icon={faPlusCircle} className="no-bubble" />
                            </button>
                        </td>
                        {!isMobile &&
                            <td className="schema-event-container "   >

                                {event.map((item, index) => {
                                    return <SchemaEventAbstract key={index} index={index} event={item} />
                                })}


                            </td>
                        }


                    </tr>

                </table>

            </div>

        </div>

    </div>
}



const SchemaEventAbstract = (props) => {
    const { event: eventValue, index } = props
    const event = eventValue && typeof eventValue === 'object' ? eventValue : {}
    const [componentMount, setComponentMount] = useState(true)
    let constants = useSelector((state) => state.constants.constants) || {}

    let status = event.status
    let attendanceMode = event.attendance_mod
    let performerType = event.performer_type
    let attendanceDetails = event.attendance_mode && typeof event.attendance_mode === 'object'
        ? event.attendance_mode
        : {}
    let performerName = event.performer_name
    let name = event.name
    let description = event.description
    let imageUrl = event.image_url
    let start = event.event_start
    let end = event.event_end
    const { variableValue } = useVariable()


    const [ticket, setTicket] = useState(Array.isArray(event.event_ticket) ? event.event_ticket : [])

    const { isMobile } = useIsMobile()


    if (!componentMount) {
        return <Fragment></Fragment>
    }


    return <div className={`schema-event-abstract mb-10 bg-maryam shadow ${!isMobile ? 'p-5' : 'p-2'} rounded`}>
        <div className="mb-10">
            <table>

                <tr  >
                    <td>
                        <label>EventName: </label>
                    </td>
                    <td>
                        <input name={`event[${index}][name]`} type="text" placeholder="event name" defaultValue={name} />
                    </td>

                    {!isMobile &&
                        <Fragment>
                            <td>
                                <label>
                                    EventDescription:
                                </label>
                            </td>
                            <td>
                                <textarea name={`event[${index}][description]`} placeholder="event description" defaultValue={description} />
                            </td>
                        </Fragment>
                    }
                </tr>
                {isMobile &&
                    <tr>
                        <td>
                            <label>
                                EventDescription:
                            </label>
                        </td>
                        <td>
                            <textarea name={`event[${index}][description]`} placeholder="event description" defaultValue={description} />
                        </td>
                    </tr>
                }
                <tr>
                    <td>
                        <label>Event Start</label>
                    </td>
                    <td>
                        <input name={`event[${index}][event_start]`} type="datetime-local" placeholder="event start" defaultValue={start} />
                    </td>
                    {!isMobile &&
                        <Fragment>
                            <td>
                                <label>Event End</label>
                            </td>
                            <td>
                                <input name={`event[${index}][event_end]`} type="datetime-local" placeholder="event end" defaultValue={end} />
                            </td>
                        </Fragment>
                    }
                </tr>
                {isMobile &&
                    <tr>
                        <td>
                            <label>Event End</label>
                        </td>
                        <td>
                            <input name={`event[${index}][event_end]`} type="datetime-local" placeholder="event end" defaultValue={end} />
                        </td>
                    </tr>
                }
                <tr>
                    <td>EventImage: </td>
                    <td>
                        <input name={`event[${index}][image_url]`} type="text" placeholder="event image url" defaultValue={imageUrl} />
                    </td>
                </tr>




                <EventStatus index={index} status={status} />
                <EventAttendanceMode index={index} attendanceMode={attendanceMode} attendanceDetails={attendanceDetails} />
                <EventPerformerType index={index} performerType={performerType} performerName={performerName} />

                {ticket.map((item, key) => {

                    return <EventTicket ticket={item} key={key} evIndex={index} evtIndex={key} />
                })}

                <tr>
                    {!isMobile &&
                        <td>
                            <label>Add Event Ticket: <InfoIcon withBubble={true} icon={faInfoCircle} title="add event ticket" /></label>
                            {" "}<button type="button" name="schema-add-abstract-btn" data-type="event_ticket" className="btn btn-secondary" onClick={() => {
                                let update = ticket.length !== 0 ? [...ticket] : []

                                setTicket(() => {
                                    update.push({})
                                    return update
                                })
                            }} >
                                <InfoIcon icon={faPlusCircle} className="no-bubble" />
                            </button>

                        </td>
                    }
                    {isMobile &&
                        <Fragment>
                            <td>
                                <label>Add Event Ticket: <InfoIcon withBubble={true} icon={faInfoCircle} title="add event ticket" /></label>

                            </td>
                            <td>
                                <button type="button" name="schema-add-abstract-btn" data-type="event_ticket" className="btn btn-secondary" onClick={() => {
                                    let update = ticket.length !== 0 ? [...ticket] : []

                                    setTicket(() => {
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
                        <label>Remove Event: </label>
                    </td>
                    <td>
                        <button type="button" name="schema-remove-abstract-btn" data-type="event" className="btn btn-secondary"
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


const EventStatus = (props) => {

    const { index, status } = props

    let constants = useSelector((state) => state.constants.constants) || {}
    let SCHEMA_EVENT_STATUS = constants.SCHEMA_EVENT_STATUS || {}

    let eventStatusOptions = []

    Object.keys(SCHEMA_EVENT_STATUS).forEach((key) => {
        let item = SCHEMA_EVENT_STATUS[key]
        eventStatusOptions.push(<option key={key} value={item} >{key}</option>)
    })
    return <tr >

        <td>
            <label>
                Event Status
            </label>
        </td>
        <td>
            <select name={`event[${index}][status]`} defaultValue={status} >
                <option value="">
                    None
                </option>

                {eventStatusOptions
                }

            </select>
        </td>
    </tr>
}


const EventAttendanceMode = (props) => {

    const { index, attendanceMode, attendanceDetails } = props
    let constants = useSelector((state) => state.constants.constants) || {}
    let SCHEMA_EVENT_ATTENDANCE_MODE = constants.SCHEMA_EVENT_ATTENDANCE_MODE || {}

    const [availabilityOnlineMount, setAvailabilityOnlineMount] = useState(attendanceMode === 'OnlineEventAttendanceMode')
    const [availabilityOfflineMount, setAvailabilityOfflineMount] = useState(attendanceMode === 'OfflineEventAttendanceMode')
    const [availabilityMixedMount, setAvailabilityMixedMount] = useState(attendanceMode === 'MixedEventAttendanceMode')

    const onChangeAvailability = (event) => {
        let value = event.target.value
        setAvailabilityMixedMount(false)
        setAvailabilityOfflineMount(false)
        setAvailabilityOnlineMount(false)

        switch (value) {
            case 'OnlineEventAttendanceMode':
                setAvailabilityOnlineMount(true)
                break
            case 'OfflineEventAttendanceMode':
                setAvailabilityOfflineMount(true)
                break
            case 'MixedEventAttendanceMode':
                setAvailabilityMixedMount(true)
                break
            default:
                setAvailabilityMixedMount(false)
                setAvailabilityOfflineMount(false)
                setAvailabilityOnlineMount(false)
        }
    }


    let attendanceModeOptions = []

    Object.keys(SCHEMA_EVENT_ATTENDANCE_MODE).forEach((key) => {
        let item = SCHEMA_EVENT_ATTENDANCE_MODE[key]
        attendanceModeOptions.push(<option key={key} value={item} >{key}</option>)
    })

    return <Fragment>
        <tr >

            <td>
                <label>Attendance Mode</label>
            </td>

            <td>
                <select name={`event[${index}][attendance_mod]`} defaultValue={attendanceMode} onChange={onChangeAvailability} >
                    <option value="">
                        None
                    </option>



                    {attendanceModeOptions}

                </select>
            </td>


        </tr>

        {availabilityOnlineMount && <EventAvailabilityOnline index={index} attendanceMode={attendanceDetails} />}
        {availabilityOfflineMount && <EventAvailabilityOffline index={index} attendanceMode={attendanceDetails} />}
        {availabilityMixedMount && <EventAvailabilityMixed index={index} attendanceMode={attendanceDetails} />}
    </Fragment>
}


const EventPerformerType = (props) => {

    const { index, performerType, performerName } = props

    let constants = useSelector((state) => state.constants.constants) || {}

    let SCHEMA_EVENT_PERFORMER_TYPE = constants.SCHEMA_EVENT_PERFORMER_TYPE || {}
    const { isMobile } = useIsMobile()
    let performerTypeOptions = []

    Object.keys(SCHEMA_EVENT_PERFORMER_TYPE).forEach((key) => {

        let item = SCHEMA_EVENT_PERFORMER_TYPE[key]

        performerTypeOptions.push(<option key={key} value={item} >{key}</option>)

    })


    return <Fragment>
        <tr >

            <td>
                <label>
                    PerformerType:
                </label>
            </td>
            <td>
                <select name={`event[${index}][performer_type]`} defaultValue={performerType} >
                    <option value="">
                        None
                    </option>

                    {
                        performerTypeOptions
                    }

                </select>
            </td>


            {!isMobile &&
                <Fragment>
                    <td>
                        <label>PerformerName: </label>
                    </td>
                    <td>
                        <input name={`event[${index}][performer_name]`} type="text" placeholder="performer name" defaultValue={performerName} />
                    </td>
                </Fragment>
            }

        </tr>
        {isMobile &&

            <tr>
                <td>
                    <label>PerformerName: </label>
                </td>
                <td>
                    <input name={`event[${index}][performer_name]`} type="text" placeholder="performer name" defaultValue={performerName} />
                </td>
            </tr>
        }
    </Fragment>
}



const EventTicket = (props) => {

    const { ticket: ticketValue, evIndex, evtIndex } = props
    const ticket = ticketValue && typeof ticketValue === 'object' ? ticketValue : {}
    let constants = useSelector((state) => state.constants.constants) || {}
    let SCHEMA_EVENT_TICKET_AVAILABILITY = constants.SCHEMA_EVENT_TICKET_AVAILABILITY || {}
    let SCHEMA_EVENT_CURRENCY = constants.SCHEMA_EVENT_CURRENCY || {}
    const { variableMapping } = useVariable()



    const [componentMount, setComponentMount] = useState(true)

    const { isMobile } = useIsMobile()



    const removeTicket = () => {
        setComponentMount(false)
    }


    let currency = []
    variableMapping(SCHEMA_EVENT_CURRENCY, (key) => {

        currency.push(<option key={key} value={key} >{SCHEMA_EVENT_CURRENCY[key]}{' / '}{key}</option>)
    })

    let ticketAvailabilityOptions = []

    Object.keys(SCHEMA_EVENT_TICKET_AVAILABILITY).forEach((key) => {
        let item = SCHEMA_EVENT_TICKET_AVAILABILITY[key]
        ticketAvailabilityOptions.push(<option key={key} value={item} >{key}</option>)
    })


    if (!componentMount) {
        return <Fragment></Fragment>
    }

    return <Fragment >

        <tr>
            <td>
                <label>TicketName: </label>
            </td>
            <td>
                <input name={`event[${evIndex}][event_ticket][${evtIndex}][name]`} type="text" placeholder="name" defaultValue={ticket.name} />
            </td>
            {!isMobile &&
                <Fragment>
                    <td>
                        <label>TicketPrice</label>
                    </td>
                    <td>
                        <input name={`event[${evIndex}][event_ticket][${evtIndex}][price]`} type="text" placeholder="price" defaultValue={ticket.price} />
                    </td>
                </Fragment>
            }
        </tr>
        {isMobile &&
            <tr>
                <td>
                    <label>TicketPrice</label>
                </td>
                <td>
                    <input name={`event[${evIndex}][event_ticket][${evtIndex}][price]`} type="text" placeholder="price" defaultValue={ticket.price} />
                </td>
            </tr>
        }
        <tr>
            <td>
                <label>TicketUrl: </label>
            </td>
            <td>
                <input name={`event[${evIndex}][event_ticket][${evtIndex}][url]`} type="text" placeholder="url" defaultValue={ticket.url} />
            </td>
            {!isMobile &&
                <Fragment>
                    <td>
                        <label>AvailableFrom: </label>
                    </td>
                    <td>
                        <input name={`event[${evIndex}][event_ticket][${evtIndex}][available_date]`} type="datetime-local" placeholder="event available from" defaultValue={ticket.available_date} />
                    </td>
                </Fragment>
            }
        </tr>
        {isMobile &&
            <tr>
                <td>
                    <label>AvailableFrom: </label>
                </td>
                <td>
                    <input name={`event[${evIndex}][event_ticket][${evtIndex}][available_date]`} type="datetime-local" placeholder="event available from" defaultValue={ticket.available_date} />
                </td>
            </tr>
        }


        <tr>
            <td>
                <label>Availability: </label>
            </td>
            <td>
                <select name={`event[${evIndex}][event_ticket][${evtIndex}][availability]`} defaultValue={ticket.availability}  >
                    <option value="">
                        Not specified
                    </option>

                    {
                        ticketAvailabilityOptions
                    }

                </select>
            </td>

            {!isMobile &&
                <Fragment>
                    <td>
                        <label>Currency: </label>
                    </td>
                    <td>
                        <select name={`event[${evIndex}][event_ticket][${evtIndex}][currency]`} defaultValue={ticket.currency}  >
                            <option value="">
                                Currency
                            </option>

                            {currency}
                        </select>
                    </td>
                    <td>
                        <button type="button" name="schema-remove-abstract-btn" data-type="event_ticket" className="btn btn-secondary" onClick={removeTicket} >
                            <InfoIcon icon={faMinusCircle} className="no-bubble" /></button>
                    </td>
                </Fragment>
            }
        </tr>
        {isMobile &&
            <Fragment>
                <tr>
                    <td>
                        <label>Currency: </label>
                    </td>
                    <td>
                        <select name={`event[${evIndex}][event_ticket][${evtIndex}][currency]`} defaultValue={ticket.currency}  >
                            <option value="">
                                Currency
                            </option>

                            {currency}
                        </select>
                    </td>

                </tr>
                <tr>
                    <td>
                        <label>Remove Ticket: </label>
                    </td>
                    <td>
                        <button type="button" name="schema-remove-abstract-btn" data-type="event_ticket" className="btn btn-secondary" onClick={removeTicket} ><InfoIcon icon={faMinusCircle} className="no-bubble" /></button>
                    </td>
                </tr>
            </Fragment>
        }


    </Fragment>
}

const EventAvailabilityOnline = (props) => {
    const { index, attendanceMode } = props

    let constants = useSelector((state) => state.constants.constants) || {}
    let timezones = constants.timezones || {}
    let streamUrl = attendanceMode ? attendanceMode.stream_url : ''
    let timezone = attendanceMode ? attendanceMode.timezone : timezones[0]

    const { isMobile } = useIsMobile()

    let timezoneOptions = []

    Object.keys(timezones).forEach((key) => {
        let item = timezones[key]
        timezoneOptions.push(<option value={item} key={key} >{key}</option>)
    })
    return <Fragment>
        <tr  >
            <td>
                <label>EventStreamUrl: </label>
            </td>
            <td>
                <input name={`event[${index}][attendance_mode][stream_url]`} type="text" placeholder="event stream url" defaultValue={streamUrl} />
            </td>
            {!isMobile &&
                <Fragment>
                    <td>
                        <label>Timezone: </label>
                    </td>
                    <td>
                        <select name={`event[${index}][attendance_mode][timezone]`} defaultValue={timezone} >

                            {timezoneOptions}

                        </select>
                    </td>
                </Fragment>
            }
        </tr>

        {isMobile &&

            <tr>
                <td>
                    <label>Timezone: </label>
                </td>
                <td>
                    <select name={`event[${index}][attendance_mode][timezone]`} defaultValue={timezone} >

                        {timezoneOptions}

                    </select>
                </td>
            </tr>
        }
    </Fragment>
}

const EventAvailabilityOffline = (props) => {
    const { index, attendanceMode } = props
    let constants = useSelector((state) => state.constants.constants) || {}
    let COUNTRIES = constants.COUNTRIES || {}

    let locationName = attendanceMode ? attendanceMode.location_name : ''
    let zipCode = attendanceMode ? attendanceMode.zip_code : ''
    let city = attendanceMode ? attendanceMode.city : ''
    let street = attendanceMode ? attendanceMode.street : ''
    let country = attendanceMode ? attendanceMode.country : COUNTRIES[0]
    let state = attendanceMode ? attendanceMode.state : ''

    const { isMobile } = useIsMobile()

    let countries = []

    Object.keys(COUNTRIES).forEach((key) => {

        countries.push(<option value={key} key={key} >{COUNTRIES[key]}</option>)
    })
    return <Fragment  >

        <tr>
            <td>
                <label>Location Name: </label>
            </td>
            <td>
                <input name={`event[${index}][attendance_mode][location_name]`} type="text" placeholder="event location name" defaultValue={locationName} />
            </td>
            {!isMobile &&
                <Fragment>
                    <td>
                        <label>ZIP Code: </label>
                    </td>
                    <td>
                        <input name={`event[${index}][attendance_mode][zip_code]`} type="text" placeholder="event zip code" defaultValue={zipCode} />
                    </td>
                </Fragment>
            }
        </tr>
        {isMobile &&
            <tr>
                <td>
                    <label>ZIP Code: </label>
                </td>
                <td>
                    <input name={`event[${index}][attendance_mode][zip_code]`} type="text" placeholder="event zip code" defaultValue={zipCode} />
                </td>
            </tr>
        }
        <tr>
            <td>
                <label>City: </label>
            </td>
            <td>
                <input name={`event[${index}][attendance_mode][city]`} type="text" placeholder="event city" defaultValue={city} />
            </td>
            {!isMobile &&
                <Fragment>
                    <td>
                        <label>Street: </label>
                    </td>
                    <td>
                        <input name={`event[${index}][attendance_mode][street]`} type="text" placeholder="event street" defaultValue={street} />
                    </td>
                </Fragment>
            }
        </tr>
        {isMobile &&
            <tr>
                <td>
                    <label>Street: </label>
                </td>
                <td>
                    <input name={`event[${index}][attendance_mode][street]`} type="text" placeholder="event street" defaultValue={street} />
                </td>
            </tr>
        }

        <tr>
            <td>
                <label>State: </label>
            </td>
            <td>
                <input name={`event[${index}][attendance_mode][state]`} type="text" placeholder="state shortcut for example LA" defaultValue={state} />
            </td>
            {!isMobile &&
                <Fragment>
                    <td><label>Country: </label></td>
                    <td>
                        <select name={`event[${index}][attendance_mode][country]`} defaultValue={country} >

                            {countries}

                        </select>
                    </td>
                </Fragment>
            }

        </tr>

        {isMobile &&
            <tr>
                <td><label>Country: </label></td>
                <td>
                    <select name={`event[${index}][attendance_mode][country]`} defaultValue={country} >

                        {countries}

                    </select>
                </td>
            </tr>
        }


    </Fragment>
}


const EventAvailabilityMixed = (props) => {
    const { index, attendanceMode } = props



    return <Fragment>
        <EventAvailabilityOnline index={index} attendanceMode={attendanceMode} />
        <EventAvailabilityOffline index={index} attendanceMode={attendanceMode} />
    </Fragment>
}
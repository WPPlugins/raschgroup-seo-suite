import { useEffect } from "react";
import { useDispatch, useSelector } from "react-redux";
import useVariable from '../hook/useVariable';

import useFilter from "../hook/useFilter";
import useIsMobile from "../hook/useIsMobile";
import { filterActions } from "../store/filter-slice";
import DesktopComponent from "./DesktopComponent";
import MobileComponent from "./MobileComponent";


export default function FAQs(props) {

    const { isMobile } = useIsMobile()
    const { doFilter } = useFilter()

    let filter = useSelector((state) => state.filter.filter)

    useEffect(() => {

        doFilter()
    }, [doFilter, filter])

    let dispatch = useDispatch()
    const { variableValue } = useVariable()



    return <div className="p-3 mb-3" >

        <input type="text" name="filter-title" className="mb-2 rounded p-2" defaultValue={filter.search} placeholder="Search FAQs" onInput={(event) => {
            let value = variableValue(event.target.value)


            dispatch(filterActions.setFilter({
                key: 'search',
                value
            }))



        }} />



        {!isMobile ? <DesktopComponent /> : <MobileComponent />}
    </div>

}


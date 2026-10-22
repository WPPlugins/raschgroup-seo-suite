import { createSlice } from "@reduxjs/toolkit";

const $ = window.jQuery;

const formSlice = createSlice({
    name: "form",
    initialState: { inputs: null },
    reducers: {
        setInput(state, action) {
            let key = action.payload.key
            let value = action.payload.value
            let type = action.payload.type !== undefined ? action.payload.type : 'single'
            let event = action.payload.event !== undefined ? action.payload.event : 'add'
            let isInArray=$.inArray(value, state.inputs[key]) !== -1
            let isDefaultNull=state.inputs[key]===null

            switch (type) {
                case 'array':


                    switch (event) {
                        case 'remove':
                            if(isInArray){
                                 state.inputs[key].splice(state.inputs[key].indexOf(value), 1);
                            }
                            break
                        case 'add':
                            if (!isInArray) {
                                state.inputs[key] = !isDefaultNull?[...state.inputs[key], value]:[value]
                            }
                            break
                        default:
                            if(!isInArray){
                                state.inputs[key] = !isDefaultNull?[...state.inputs[key], value]:[value]
                            }


                    }
                    break
                case 'single':
                    switch (event) {
                        case 'remove':
                            state.inputs[key] =  null

                            break
                        case 'add':
                            state.inputs[key] = value
                            break
                        default:
                            state.inputs[key] = value

                    }
                    break
                default:
                    state.inputs[key] = value


            }
        },


        setInitState(state, action) {
            state.inputs = action.payload
        },

    },
});

export default formSlice;

export const formActions = formSlice.actions;

import { createSlice } from "@reduxjs/toolkit"


const initSlice = createSlice({
  name: "init",
  initialState: {
    rsoRest: null,
    token: null,
    faqs:null,
    filteredFAQs:null,
    settings:null
    
  },
  reducers: {
    setInit(state, action) {
      action.payload.keys.forEach((item)=>{
        state[item.key] = item.value
      })
    }
       
  },
});

export default initSlice

export const initActions = initSlice.actions;

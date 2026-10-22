import { createSlice } from "@reduxjs/toolkit"


  const filterSlice = createSlice({
    name: "filter",
    initialState: {
      filter: {
               search:null,
               
      },
    
    },
    reducers: {
      setFilter(state,action){
        
          state.filter[action.payload.key]=action.payload.value
      },
      
    },
  });
  
  export default filterSlice
  
  export const filterActions = filterSlice.actions;
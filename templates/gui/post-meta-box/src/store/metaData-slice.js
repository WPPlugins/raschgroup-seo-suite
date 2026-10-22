import { createSlice } from "@reduxjs/toolkit";

const metaDataSlice = createSlice({
  name: "metaData",
  initialState: {
    metaData: null,
    postId:null,
    rsoRest:null,
    strJson:null,
    token:null
  },
  reducers: {
    setMetaData(state, action) {
      state.metaData = action.payload;
    },
    setPostId(state,action){
      state.postId=action.payload
    },
    setRsoRest(state,action){
      state.rsoRest=action.payload
    },
    setStrJSon(state,action){
      state.strJson=action.payload
    },
    setToken(state,action){
      state.token=action.payload
    }
  },
});

export default metaDataSlice;

export const metaDataActions = metaDataSlice.actions;

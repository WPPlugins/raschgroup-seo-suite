import { createSlice } from "@reduxjs/toolkit";

const seoDataSlice = createSlice({
  name: "seoData",
  initialState: {
    seoData: null,
  },
  reducers: {
    setSeoData(state, action) {
      state.seoData = action.payload;
    },
  },
});

export default seoDataSlice;

export const seoDataActions = seoDataSlice.actions;

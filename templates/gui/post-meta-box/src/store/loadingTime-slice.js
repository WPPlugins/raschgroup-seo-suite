import { createSlice } from "@reduxjs/toolkit";

const loadingTimeSlice = createSlice({
  name: "loadingTime",
  initialState: {
    loadingTime: null,
  },
  reducers: {
    setLoadingTime(state, action) {
      state.loadingTime = action.payload;
    },
  },
});

export default loadingTimeSlice;

export const loadingTimeActions = loadingTimeSlice.actions;

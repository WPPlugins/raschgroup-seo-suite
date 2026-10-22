import { createSlice } from "@reduxjs/toolkit";

const optionSlice = createSlice({
  name: "option",
  initialState: {
    option: null,
  },
  reducers: {
    setOption(state, action) {
      state.option = action.payload;
    },
  },
});

export default optionSlice;

export const optionActions = optionSlice.actions;

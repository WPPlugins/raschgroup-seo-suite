import { createSlice } from "@reduxjs/toolkit";

const constantsSlice = createSlice({
  name: "constants",
  initialState: {
    constants: null,
  },
  reducers: {
    setConstants(state, action) {
      state.constants = action.payload;
    },
  },
});

export default constantsSlice;

export const constantsActions = constantsSlice.actions;

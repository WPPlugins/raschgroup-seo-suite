import { createSlice } from "@reduxjs/toolkit";

const schemaDataSlice = createSlice({
  name: "schemaData",
  initialState: {
    schemaData: null,
  },
  reducers: {
    setSchemaData(state, action) {
      state.schemaData = action.payload;
    },
  },
});

export default schemaDataSlice;

export const schemaDataActions = schemaDataSlice.actions;

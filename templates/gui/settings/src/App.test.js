import { render, screen } from '@testing-library/react';
import { Provider } from 'react-redux';
import App from './App';
import store from './store';
import { variableBoolean } from './hook/useVariable';

jest.mock('./component/Settings', () => function MockSettings() {
  return require('react').createElement('div', null, 'RSO settings loaded');
});

jest.mock('./hook/useFetch', () => () => ({
  fetchData: (url, options, callback) => {
    if (url.includes('constant?')) {
      callback({ post_types: [], categories: [] });
    } else if (url.includes('option?')) {
      callback({ rsosesu_html_format: false });
    } else if (url.includes('setting?')) {
      callback({ XSLTProcessor: true });
    } else if (url.includes('capability?')) {
      callback({ manage_options: true });
    }
  }
}));

beforeEach(() => {
  window.rsosesu_object = {
    rest_api: '/wp-json/rsosesu_rest/',
    token: 'test-nonce'
  };
});

test('loads the settings application inside Redux', async () => {
  render(
    <Provider store={store}>
      <App />
    </Provider>
  );

  expect(await screen.findByText('RSO settings loaded')).toBeInTheDocument();
});

test.each([
  [false, false],
  [0, false],
  ['0', false],
  [null, false],
  [undefined, false],
  [true, true],
  [1, true],
  ['1', true],
  ['true', true]
])('normalizes checkbox value %p to %p', (value, expected) => {
  expect(variableBoolean(value)).toBe(expected);
});

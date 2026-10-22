import { Fragment, useState } from "react";
import "./App.css";
import Backdrop from "./component/Backdrop";
import Modal from "./component/Modal";
import { useDispatch } from "react-redux";
import { backdropActions } from "./store/backdrop-slice";
import InfoIcon from "./component/InfoIcon";
import { faInfoCircle } from "@fortawesome/free-solid-svg-icons";

function App() {
  const [showModal, setShowModal] = useState(false);

  let dispatch = useDispatch();
  return (
    <div className="gui">
      <Backdrop />
      {!showModal && (
        <button
          className="rsosesu-help-trigger"
          type="button"
          aria-label="Open license help"
          onClick={() => {
            setShowModal(true);
            dispatch(backdropActions.toggleBackdrop());
          }}
        >
          <InfoIcon icon={faInfoCircle} />
          <span>License help</span>
        </button>
      )}
      {showModal && (
        <Modal
          body={<ModalBody />}
          header={<strong>RSO</strong>}
          onClose={() => {
            setShowModal(false);
            dispatch(backdropActions.toggleBackdrop());
          }}
        />
      )}
    </div>
  );
}

export default App;

const ModalBody = () => {
  let errors =
    window.rsosesuGuiData !== undefined && window.rsosesuGuiData.errors !== undefined
      ? window.rsosesuGuiData.errors
      : {};

  const errorItems = errors
    ? Object.keys(errors).map((key) => {
        let message = errors[key];
        return (
          <div
            key={key}
            className="bg-warning w-100 nfc p-2 shadow border border-secondary mb-2"
          >
            <h5>{key}</h5>
            <p>{message}</p>
          </div>
        );
      })
    : [];
  return (
    <Fragment>
      <div style={{ padding: 30 }} className="w-50">
        {errorItems}
      </div>
      <ContactForm diagnostics={errors} />
    </Fragment>
  );
};

const ContactForm = ({ diagnostics }) => {
  const support = window.rsosesuGuiData?.support || "";
  const supportNonce = window.rsosesuGuiData?.supportNonce || "";

  const [message, setMessage] = useState("");
  const [email, setEmail] = useState("");
  const [website, setWebsite] = useState("");

  const [success, setSuccess] = useState(false);
  const [error, setError] = useState(false);

  return (
    <form
      className="bg-white left-col w-50"
      onSubmit={(e) => {
        e.preventDefault();
        if (!support || !supportNonce) {
          setError(true);
          return;
        }
        let status;
        let body = new FormData();
        body.append("token", supportNonce);
        body.append("email", email);
        body.append("message", message);
        body.append("diagnostics", JSON.stringify(diagnostics || {}));
        body.append("website", website);
        fetch(support, {
          body,
          method: "POST",
          credentials: "same-origin",
          headers: { "X-WP-Nonce": supportNonce }
        })
          .then((res) => {
            status = res.status;
            return res.json();
          })
          .then(() => {
            if (status !== 200) {
              setError(true);
              setTimeout(() => {
                setError(false);
              }, 3000);
              return;
            }
            setSuccess(true);
            setTimeout(() => {
              setSuccess(false);
            }, 3000);
          })
          .catch(() => {
            setError(true);
            setTimeout(() => {
              setError(false);
            }, 3000);
          });
      }}
    >
      {success &&  <div className="bg-success p-2 border border-secondary text-white" ><p>Your request has been successfully submitted.</p></div>}
      {error && <div className="bg-danger p-2 border border-secondary text-white" ><p>An error occurred while sending the request.</p></div>}
      <div className="bg-warning shadow border border-secondary p-2">
        <p>
          Please provide a valid email address. You will receive a reply to your
          inquiry via email; you will be notified after sending.
        </p>
      </div>
      <div className="form-group">
        <label htmlFor="email">Email</label>
        <input
          className="form-control"
          id="email"
          type="email"
          required
          onInput={(e) => {
            setEmail(e.target.value);
          }}
        />
      </div>
      <div aria-hidden="true" style={{ position: "absolute", left: "-10000px", width: 1, height: 1, overflow: "hidden" }}>
        <label htmlFor="support-website">Website</label>
        <input id="support-website" type="text" tabIndex="-1" autoComplete="off" value={website} onChange={(e) => setWebsite(e.target.value)} />
      </div>
      <div className="form-group">
        <label htmlFor="message">Message to admin</label>
        <textarea
          id="message"
          type="text"
          className="form-control"
          placeholder="Message"
          required
          cols={50}
          rows={10}
          onInput={(e) => {
            setMessage(e.target.value);
          }}
        />
        <button type="submit" className="btn btn-secondary">
          Send
        </button>
      </div>
    </form>
  );
};

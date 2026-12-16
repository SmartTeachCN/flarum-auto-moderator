import Component from "flarum/common/Component";

export default class AutoModeratorInstructions extends Component {
  view() {
    return (
      <div className="AutoModeratorInstructions">
        <h4>
          {app.translator.trans(
            "nodeloc-auto-moderator.admin.automoderator_instructions.header"
          )}
        </h4>
        <ul>
          {app.translator.trans(
            "nodeloc-auto-moderator.admin.automoderator_instructions.text",
            { li: <li /> }
          )}
        </ul>
      </div>
    );
  }
}

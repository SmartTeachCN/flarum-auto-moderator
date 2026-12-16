import Component from "flarum/common/Component";
import GroupSelector from "./GroupSelector";

export default class GroupActionDriverSettings extends Component {
  view() {
    const settings = this.attrs.settings;

    return (
      <GroupSelector
        value={settings().group_id}
        customOnly={this.attrs.driverType === "action"}
        onchange={(val) => settings({ group_id: val })}
      ></GroupSelector>
    );
  }
}

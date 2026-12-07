import { UnitProfileCard, UnitProfileRow } from 'app/components/units/helpers';

// A list's row (`unitType` "list") is the canonical sidebar/list row; everywhere else a space has the same card as people's:
// its picture (the cover where it has none), the name, the members and followers, then Join and Follow.
export default function Unit({ data, unitType, module }) {
    if (unitType === 'list') {
        return <UnitProfileRow data={data} />;
    }

    return <UnitProfileCard data={data} unitType={unitType} module={module} />;
}

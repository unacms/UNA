import {
    resolveUnitVariant,
    UnitContentCard,
} from 'app/components/units/helpers';
const Units = {};

// A post's card in lists, search results, and compact slots: UnitContentCard, as UNA's site draws it.
Units.Base = function Base({ data, listIndex }) {
    return <UnitContentCard data={data} module="bx_posts" listIndex={listIndex} />;
};
Units.Search = Units.Base;
Units.Small = Units.Base;

export default function BxPosts({ data, module, unitType, mode, listIndex }) {
    const Component = resolveUnitVariant(Units, { module, unitType, mode });
    return <Component data={data} listIndex={listIndex} />;
}

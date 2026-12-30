#!/usr/bin/env python3
"""Regenerate the numbered installer files from a pre-split revision.

    git show <revision>:install/sql/system.sql > /tmp/system.sql
    python3 scripts/release/split_system.py /tmp/system.sql /tmp/una-system

This targets the installer's SQL conventions. Check the resulting database against
an unsplit install before adopting a split, especially after adding new tables.
"""

import argparse
from collections import Counter
from dataclasses import dataclass
from pathlib import Path
import re


# Keep table ownership explicit. A new table needs a decision before it can move.
GROUPS = {
    '010-init.sql': ['sys_keys'],
    '020-options.sql': [
        'sys_options', 'sys_options_categories', 'sys_options_types', 'sys_options_mixes',
        'sys_options_mixes2options',
    ],
    '030-localization.sql': [
        'sys_localization_categories', 'sys_localization_keys', 'sys_localization_languages',
        'sys_localization_strings',
    ],
    '040-accounts.sql': [
        'sys_sessions', 'sys_accounts', 'sys_accounts_password', 'sys_accounts_pictures',
        'sys_accounts_tours', 'sys_accounts_pictures_resized', 'sys_profiles', 'sys_profiles_track',
    ],
    '050-acl.sql': [
        'sys_acl_actions', 'sys_acl_actions_track', 'sys_acl_matrix', 'sys_acl_levels',
        'sys_acl_levels_members',
    ],
    '060-privacy.sql': [
        'sys_objects_privacy', 'sys_privacy_defaults', 'sys_privacy_groups', 'sys_privacy_groups_custom',
        'sys_privacy_groups_custom_members', 'sys_privacy_groups_custom_memberships',
    ],
    '070-modules.sql': ['sys_modules', 'sys_modules_file_tracks', 'sys_modules_relations', 'sys_migrations'],
    '080-alerts.sql': [
        'sys_alerts_handlers', 'sys_alerts', 'sys_alerts_cache_triggers', 'sys_alerts_log', 'sys_alerts_desc',
    ],
    '090-cron.sql': ['sys_background_jobs', 'sys_cron_jobs'],
    '100-logs.sql': ['sys_audit', 'sys_admin_log', 'sys_objects_logs', 'sys_logger'],
    '110-metrics.sql': ['sys_statistics', 'sys_objects_chart', 'sys_objects_metrics'],
    '120-injections.sql': ['sys_injections', 'sys_injections_admin', 'sys_preloader'],
    '130-messaging.sql': [
        'sys_objects_push', 'sys_objects_sms', 'sys_queue_push', 'sys_queue_email', 'sys_email_templates',
    ],
    '140-integrations.sql': [
        'sys_objects_editor', 'sys_objects_iconset', 'sys_objects_player', 'sys_objects_embeds',
        'sys_iframely_data', 'sys_embeded_data', 'sys_objects_file_handlers', 'sys_objects_captcha',
        'sys_objects_auths', 'sys_objects_live_updates', 'sys_objects_payments', 'sys_objects_location_field',
        'sys_objects_location_map',
    ],
    '150-search.sql': [
        'sys_objects_rss', 'sys_objects_search', 'sys_objects_search_extended', 'sys_search_extended_fields',
        'sys_search_extended_sorting_fields', 'sys_objects_content_info', 'sys_content_info_grids',
    ],
    '160-connections.sql': [
        'sys_objects_recommendation', 'sys_recommendation_criteria', 'sys_recommendation_data',
        'sys_objects_connection', 'sys_profiles_conn_bans', 'sys_profiles_conn_relations',
        'sys_profiles_conn_subscriptions', 'sys_profiles_conn_friends',
        'sys_profiles_conn_private_subscriptions',
    ],
    '170-comments.sql': [
        'sys_objects_cmts', 'sys_cmts_images', 'sys_cmts_images_preview', 'sys_cmts_images2entries',
        'sys_cmts_ids', 'sys_cmts_meta_keywords', 'sys_cmts_meta_mentions', 'sys_cmts_votes',
        'sys_cmts_votes_track', 'sys_cmts_reactions', 'sys_cmts_reactions_track', 'sys_cmts_reports',
        'sys_cmts_reports_track', 'sys_cmts_scores', 'sys_cmts_scores_track', 'sys_cmts_reads',
    ],
    '180-engagement.sql': [
        'sys_objects_vote', 'sys_objects_score', 'sys_form_fields_votes', 'sys_form_fields_votes_track',
        'sys_form_fields_reaction', 'sys_form_fields_reaction_track', 'sys_badges', 'sys_badges2objects',
        'sys_objects_report', 'sys_objects_view', 'sys_objects_favorite', 'sys_objects_feature',
    ],
    '190-taxonomy.sql': [
        'sys_labels', 'sys_objects_metatags', 'sys_objects_category', 'sys_categories',
        'sys_categories2objects',
    ],
    '200-storage.sql': [
        'sys_files', 'sys_images', 'sys_images_custom', 'sys_images_resized', 'sys_images_editor',
        'sys_images_editor_resized', 'sys_videos_editor', 'sys_videos_editor_resized', 'sys_wiki_files',
        'sys_wiki_images_resized', 'sys_objects_storage', 'sys_storage_user_quotas', 'sys_storage_tokens',
        'sys_storage_ghosts', 'sys_storage_deletions', 'sys_objects_uploader',
    ],
    '210-mime-types.sql': ['sys_storage_mime_types'],
    '220-transcoder.sql': [
        'sys_objects_transcoder', 'sys_transcoder_images_files', 'sys_transcoder_videos_files',
        'sys_transcoder_audio_files', 'sys_transcoder_filters', 'sys_transcoder_queue',
        'sys_transcoder_queue_files',
    ],
    '230-forms.sql': [
        'sys_objects_form', 'sys_form_displays', 'sys_form_inputs', 'sys_form_inputs_privacy',
        'sys_form_display_inputs', 'sys_form_fields_ids', 'sys_form_pre_lists', 'sys_form_pre_values',
    ],
    '240-menus.sql': ['sys_menu_templates', 'sys_objects_menu', 'sys_menu_sets', 'sys_menu_items'],
    '250-grids.sql': ['sys_objects_grid', 'sys_grid_fields', 'sys_grid_actions'],
    '260-pages.sql': [
        'sys_objects_page', 'sys_pages_sections', 'sys_pages_types', 'sys_pages_layouts',
        'sys_pages_layout_columns', 'sys_pages_design_boxes', 'sys_pages_content_placeholders',
        'sys_pages_blocks', 'sys_pages_blocks_data', 'sys_objects_wiki', 'sys_pages_wiki_blocks',
        'sys_pages_blocks_collapsed',
    ],
    '270-urls.sql': ['sys_permalinks', 'sys_rewrite_rules', 'sys_seo_links', 'sys_seo_uri_rewrites'],
    '280-api.sql': [
        'sys_api_keys', 'sys_api_origins', 'sys_api_idempotency', 'sys_api_rate_limits', 'sys_api_tokens',
    ],
    '290-agents.sql': [
        'sys_agents_models', 'sys_agents_agents', 'sys_agents_vector_store_data', 'sys_agents_vector_store',
        'sys_agents_tools', 'sys_agents_chat_history', 'sys_agents_chat_artifacts', 'sys_agents_chat_images',
        'sys_agents_sql_log', 'sys_agents_activity', 'sys_agents_prompt_feedback', 'sys_agents_clients',
        'sys_agents_marks',
    ],
    '300-studio.sql': [
        'sys_std_roles', 'sys_std_roles_actions', 'sys_std_roles_actions2roles', 'sys_std_roles_members',
        'sys_std_pages', 'sys_std_widgets', 'sys_std_widgets_bookmarks', 'sys_std_pages_widgets',
    ],
}
OWNERS = {table: group for group, tables in GROUPS.items() for table in tables}
TARGET = re.compile(r'^(CREATE TABLE(?: IF NOT EXISTS)?|INSERT(?: IGNORE)? INTO|UPDATE)\s+`?(sys_\w+)`?(?=[\s(])', re.I)
LITERAL = re.compile(r"--(?=\s)|'(?:''|\\.|[^'\\])*'", re.S)
READ = re.compile(r'\b(?:FROM|JOIN)\s+`?(sys_\w+)\b', re.I)
VARIABLE = re.compile(r'@(\w+)')
ASSIGN = re.compile(r'^SET\s+@(\w+)\s*=', re.I)
LAST_ID = re.compile(r'\bLAST_INSERT_ID\s*\(', re.I)


@dataclass
class Statement:
    line: int
    raw: str
    sql: str
    group: str = ''


def statements(text):
    # As in Fold::statements, a semicolon at the end of a line ends a statement.
    # Keep the original bytes of comments and spacing with the statement that follows.
    items = []
    lines = text.splitlines(keepends=True)
    start = 0
    code = []
    for index, line in enumerate(lines):
        stripped = line.strip()
        if not stripped or stripped.startswith(('--', '#')):
            continue
        if not code:
            first = index + 1
        code.append(line)
        if stripped.endswith(';'):
            # The installer concatenates lines. A trailing SQL comment can swallow the next clause.
            sql = LITERAL.sub("''", ''.join(code).strip())
            if any(m[0] == '--' for m in LITERAL.finditer(''.join(code))):
                raise ValueError(f'Inline SQL comment on statement starting on line {first}')
            if ';' in sql[:-1]:
                raise ValueError(f'Multiple statements ending on line {index + 1}')
            items.append(Statement(first, ''.join(lines[start:index + 1]), sql))
            start = index + 1
            code.clear()
    if code or not items:
        raise ValueError('Empty or unterminated system SQL')
    items[-1].raw += ''.join(lines[start:])
    return items


def assign_groups(items):
    if len(OWNERS) != sum(map(len, GROUPS.values())):
        raise ValueError('A table has multiple destinations')
    created = set()
    written = set()
    previous = ''
    for item in items:
        target = TARGET.match(item.sql)
        if target:
            operation, table = target.groups()
            if table not in OWNERS:
                raise ValueError(f'Assign {table} to a file before splitting')
            item.group = OWNERS[table]
            if operation.upper().startswith('CREATE'):
                if table in created:
                    raise ValueError(f'Duplicate schema for {table}')
                created.add(table)
            else:
                written.add(table)
        elif item.sql.startswith(('DROP TABLE IF EXISTS ', 'ALTER DATABASE ', 'SET NAMES ')):
            item.group = OWNERS['sys_keys']
        elif ASSIGN.match(item.sql):
            # Capture a generated ID next to its insert. Other SETs stay with their consumer.
            if LAST_ID.search(item.sql):
                item.group = previous
        else:
            raise ValueError(f'Unsupported statement on line {item.line}')
        previous = item.group

    if written - created:
        raise ValueError(f'Missing schema for {sorted(written - created)}')
    if not items[-1].group:
        raise ValueError('Trailing assignment without a consumer')
    for index in range(len(items) - 2, -1, -1):
        if not items[index].group:
            items[index].group = items[index + 1].group


def bindings(items):
    """Track the source of each variable, generated ID and table read."""
    sources = {}
    latest_write = {}
    used = {}
    previous = None
    for item in items:
        if LAST_ID.search(item.sql):
            if previous is None:
                raise ValueError(f'Missing preceding statement on line {item.line}')
            used[item.line, 'LAST_INSERT_ID()'] = previous
        # Statements within a table retain their source order. The last preceding
        # write identifies exactly which rows a SELECT could see before the move.
        for table in READ.findall(item.sql):
            if table not in latest_write:
                raise ValueError(f'Read before creation of {table} on line {item.line}')
            used[item.line, table, 'read'] = latest_write[table]
        target = TARGET.match(item.sql)
        if target:
            if not target[1].upper().startswith('CREATE') and target[2] not in latest_write:
                raise ValueError(f'Write before creation of {target[2]} on line {item.line}')
            latest_write[target[2]] = item.line
        assignment = ASSIGN.match(item.sql)
        for var in VARIABLE.findall(item.sql[assignment.end() if assignment else 0:]):
            var = var.lower()
            if var not in sources:
                raise ValueError(f'Unbound variable {var} on line {item.line}')
            used[item.line, var] = sources[var]
        if assignment:
            sources[assignment[1].lower()] = item.line
        previous = item.line
    return used


def split(text):
    items = statements(text)
    assign_groups(items)
    ordered = sorted(items, key=lambda item: item.group)
    if bindings(items) != bindings(ordered):
        raise ValueError('Splitting changed table, variable or LAST_INSERT_ID dependencies')

    groups = {name: [] for name in GROUPS}
    for item in ordered:
        groups[item.group].append(item.raw)
    output = {name: ''.join(blocks) for name, blocks in groups.items()}
    if not all(output.values()):
        raise ValueError('Empty output file')
    if Counter(text.splitlines(True)) != Counter(line for part in output.values() for line in part.splitlines(True)):
        raise ValueError('Source lines changed')
    return output


def write_parts(source, output):
    parts = split(source.read_bytes().decode())
    output.mkdir()
    for name, content in parts.items():
        with (output / name).open('xb') as target:
            target.write(content.encode())


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('source', type=Path)
    parser.add_argument('output', type=Path)
    args = parser.parse_args()
    write_parts(args.source, args.output)

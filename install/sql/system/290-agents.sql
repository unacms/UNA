
-- AI assistants connected over MCP (BxDolAgentMark), one for each connection of an account.
-- ref: `token:<sys_api_tokens id>` or `oauth:<client id>`, NULL once it is disconnected (its marks keep the name);
-- public: whether others see its marks, on what it adds from then on.
CREATE TABLE `sys_agents_clients` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `account_id` int(11) NOT NULL,
  `ref` varchar(128) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `public` tinyint(4) NOT NULL DEFAULT '0',
  `added` int(10) unsigned NOT NULL,
  `last_used` int(10) unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `account_ref` (`account_id`, `ref`)
);

-- What the assistants added: object is the record's table (`bx_tasks_tasks`, `bx_tasks_cmts`, `bx_messenger_jots`),
-- public is the assistant's choice when it was added.
CREATE TABLE `sys_agents_marks` (
  `object` varchar(64) NOT NULL,
  `object_id` int(10) unsigned NOT NULL,
  `client_id` int(11) NOT NULL,
  `public` tinyint(4) NOT NULL DEFAULT '0',
  `added` int(10) unsigned NOT NULL,
  PRIMARY KEY (`object`, `object_id`),
  KEY `client_id` (`client_id`)
);

-- --------------------------------------------------------

CREATE TABLE `sys_agents_models` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` varchar(64) NOT NULL,
  `model` varchar(64) NOT NULL,
  `title` varchar(64) NOT NULL DEFAULT '',
  `icon` text NOT NULL,
  `docs` text NOT NULL,
  `key` varchar(255) NOT NULL DEFAULT '',
  `params` text NOT NULL,
  `params_user` text DEFAULT NULL,
  `capabilities` enum('chatllm','chatvlm','embeddings','judge') NOT NULL DEFAULT 'chatllm',
  `duplicate` tinyint(4) NOT NULL DEFAULT 1,
  `active` tinyint(4) NOT NULL DEFAULT 1,
  `changed` int(11) UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
);

SET @j = JSON_OBJECT(
    'parameters', JSON_OBJECT()
);
INSERT INTO `sys_agents_models` (`type`, `model`, `title`, `icon`, `docs`, `key`, `params`, `params_user`, `capabilities`, `duplicate`, `active`, `changed`) VALUES
('anthropic', 'claude-sonnet-4-6', 'Anthropic', 'ai-claude.svg', 'https://platform.claude.com/docs/en/about-claude/models/overview', '', CAST(@j AS CHAR), NULL, 'chatvlm', 0, 0, 0);

SET @j = JSON_OBJECT(
    'parameters', JSON_OBJECT(),
    'strict_response', FALSE
);
INSERT INTO `sys_agents_models` (`type`, `model`, `title`, `icon`, `docs`, `key`, `params`, `params_user`, `capabilities`, `duplicate`, `active`, `changed`) VALUES
('openai-responses', 'gpt-5-mini', 'OpenAI (Responses)', 'ai-openai.svg', 'https://developers.openai.com/api/docs/models', '', CAST(@j AS CHAR), NULL, 'chatvlm', 0, 0, 0);

SET @j = JSON_OBJECT(
    'endpoint', 'AZURE_ENDPOINT',
    'version', 'AZURE_API_VERSION'
);
INSERT INTO `sys_agents_models` (`type`, `model`, `title`, `icon`, `docs`, `key`, `params`, `params_user`, `capabilities`, `duplicate`, `active`, `changed`) VALUES
('azure-openai', 'gpt-5-mini', 'Azure OpenAI', 'ai-azure.svg', 'https://ai.azure.com/catalog/publishers/openai', '', CAST(@j AS CHAR), NULL, 'chatvlm', 0, 0, 0);

SET @j = JSON_OBJECT(
    'baseUri', 'https://api.together.xyz/v1',
    'parameters', JSON_OBJECT()
);
INSERT INTO `sys_agents_models` (`type`, `model`, `title`, `icon`, `docs`, `key`, `params`, `params_user`, `capabilities`, `duplicate`, `active`, `changed`) VALUES
('openai-like', 'MODEL_NAME_HERE', 'OpenAI Like', 'ai-openai.svg', 'Use any provider with the same data format like official OpenAI API', '', CAST(@j AS CHAR), NULL, 'chatllm', 0, 0, 0);

SET @j = JSON_OBJECT(
    'url', 'http://localhost:11434/api',
    'parameters', JSON_OBJECT()
);
INSERT INTO `sys_agents_models` (`type`, `model`, `title`, `icon`, `docs`, `key`, `params`, `params_user`, `capabilities`, `duplicate`, `active`, `changed`) VALUES
('ollama', 'llama3.2:1b', 'Ollama', 'ai-ollama.svg', 'Run AI models locally - https://ollama.com/library', '', CAST(@j AS CHAR), NULL, 'chatllm', 0, 0, 0);

SET @j = JSON_OBJECT(
    'parameters', JSON_OBJECT()
);
INSERT INTO `sys_agents_models` (`type`, `model`, `title`, `icon`, `docs`, `key`, `params`, `params_user`, `capabilities`, `duplicate`, `active`, `changed`) VALUES
('gemini', 'gemini-3-flash-preview', 'Gemini', 'ai-gemini.svg', 'https://ai.google.dev/gemini-api/docs/models', '', CAST(@j AS CHAR), NULL, 'chatvlm', 0, 0, 0);

SET @j = JSON_OBJECT(
    'parameters', JSON_OBJECT(),
    'strict_response', FALSE
);
INSERT INTO `sys_agents_models` (`type`, `model`, `title`, `icon`, `docs`, `key`, `params`, `params_user`, `capabilities`, `duplicate`, `active`, `changed`) VALUES
('mistral', 'mistral-medium-2508', 'Mistral', 'ai-mistral.svg', 'https://docs.mistral.ai/getting-started/models', '', CAST(@j AS CHAR), NULL, 'chatvlm', 0, 0, 0);

SET @j = JSON_OBJECT(
    'inferenceProvider', 'hf-inference/models',
    'parameters', JSON_OBJECT(
        'max_tokens', 500,
        'temperature', 0.5
    )
);
INSERT INTO `sys_agents_models` (`type`, `model`, `title`, `icon`, `docs`, `key`, `params`, `params_user`, `capabilities`, `duplicate`, `active`, `changed`) VALUES
('huggingface', 'mistralai/Mistral-7B-Instruct-v0.3', 'HuggingFace', 'ai-huggingface.svg', 'https://huggingface.co/models?pipeline_tag=text-generation', '', CAST(@j AS CHAR), NULL, 'chatllm', 0, 0, 0);

SET @j = JSON_OBJECT(
    'parameters', JSON_OBJECT(),
    'strict_response', FALSE
);
INSERT INTO `sys_agents_models` (`type`, `model`, `title`, `icon`, `docs`, `key`, `params`, `params_user`, `capabilities`, `duplicate`, `active`, `changed`) VALUES
('deepseek', 'deepseek-chat', 'Deepseek', 'ai-deepseek.svg', 'https://api-docs.deepseek.com/quick_start/pricing', '', CAST(@j AS CHAR), NULL, 'chatllm', 0, 0, 0);

SET @j = JSON_OBJECT(
    'parameters', JSON_OBJECT(),
    'strict_response', FALSE
);
INSERT INTO `sys_agents_models` (`type`, `model`, `title`, `icon`, `docs`, `key`, `params`, `params_user`, `capabilities`, `duplicate`, `active`, `changed`) VALUES
('grok', 'grok-4-1-fast-reasoning', 'Grok (X-AI)', 'ai-grok.svg', 'https://docs.x.ai/developers/models', '', CAST(@j AS CHAR), NULL, 'chatvlm', 0, 0, 0);

SET @j = JSON_OBJECT(
    'client_params', JSON_OBJECT(
        'version', 'latest',
        'region', 'us-east-1',
        'credentials', JSON_OBJECT(
            'key', '{key}',
            'secret', 'AWS_BEDROCK_SECRET'
        )
    ),
    'inferenceConfig', JSON_OBJECT()
);
INSERT INTO `sys_agents_models` (`type`, `model`, `title`, `icon`, `docs`, `key`, `params`, `params_user`, `capabilities`, `duplicate`, `active`, `changed`) VALUES
('aws-bedrock', 'google.gemma-3-12b-it', 'AWS Bedrock', 'ai-bedrock.svg', 'https://docs.aws.amazon.com/bedrock/latest/userguide/models.html', '', CAST(@j AS CHAR), NULL, 'chatvlm', 0, 0, 0);

INSERT INTO `sys_agents_models` (`type`, `model`, `title`, `icon`, `docs`, `key`, `params`, `params_user`, `capabilities`, `duplicate`, `active`, `changed`) VALUES
('cohere', 'command-a-03-2025', 'Cohere', 'ai-cohere.svg', 'https://docs.cohere.com/docs/models', '', '', NULL, 'chatllm', 0, 0, 0);

SET @j = JSON_OBJECT(
    'baseUri', 'https://api.typesafe.ai/v1',
    'timeout', 15,
    'retries', 2
);
INSERT INTO `sys_agents_models` (`type`, `model`, `title`, `icon`, `docs`, `key`, `params`, `params_user`, `capabilities`, `duplicate`, `active`, `changed`) VALUES
('typesafe', 'jev-latest', 'TypeSafe (Jev)', 'ai-typesafe.svg', 'Judge model: answers typed questions (yes/no, choice, score) about a text with probabilities and confidence instead of generating text. It can not be assigned to an agent, it is used from code - moderation, guardrails, routing, search parsing. Models - https://docs.typesafe.ai/models, API - https://docs.typesafe.ai/api', '', CAST(@j AS CHAR), NULL, 'judge', 0, 0, 0);

SET @j = JSON_OBJECT(
    'baseUri', 'https://api.moonshot.ai/v1',
    'parameters', JSON_OBJECT(
      'thinking', JSON_OBJECT(
        'type', 'disabled'
      )
    )
);
INSERT INTO `sys_agents_models` (`type`, `model`, `title`, `icon`, `docs`, `key`, `params`, `params_user`, `capabilities`, `duplicate`, `active`, `changed`) VALUES
('openai-like', 'kimi-k2.6', 'Kimi', 'ai-kimi.svg', 'Kimi - https://www.kimi.com/ai-models/kimi-k2-6', '', CAST(@j AS CHAR), NULL, 'chatvlm', 0, 0, 0);


SET @j = JSON_OBJECT(
    'url', 'http://localhost:11434/api',
    'parameters', JSON_OBJECT()
);
INSERT INTO `sys_agents_models` (`type`, `model`, `title`, `icon`, `docs`, `key`, `params`, `params_user`, `capabilities`, `duplicate`, `active`, `changed`) VALUES
('ollama-embeddings', 'all-minilm', 'Ollama', 'ai-ollama.svg', 'With Ollama you can run embedding models locally. Documentation - https://ollama.com/blog/embedding-models', '', CAST(@j AS CHAR), NULL, 'embeddings', 0, 0, 0);

SET @j = JSON_OBJECT(
    'dimensions', 1024
);
INSERT INTO `sys_agents_models` (`type`, `model`, `title`, `icon`, `docs`, `key`, `params`, `params_user`, `capabilities`, `duplicate`, `active`, `changed`) VALUES
('voyageai-embeddings', 'voyage-4-large', 'Voyage AI', 'ai-voyage.svg', 'Models - https://docs.voyageai.com/docs/embeddings, pricing - https://docs.voyageai.com/docs/embeddings', '', CAST(@j AS CHAR), NULL, 'embeddings', 0, 0, 0);

SET @j = JSON_OBJECT(
    'dimensions', 1024
);
INSERT INTO `sys_agents_models` (`type`, `model`, `title`, `icon`, `docs`, `key`, `params`, `params_user`, `capabilities`, `duplicate`, `active`, `changed`) VALUES
('openai-embeddings', 'text-embedding-3-small', 'OpenAI', 'ai-openai.svg', 'Models - https://developers.openai.com/api/docs/guides/embeddings#embedding-models', '', CAST(@j AS CHAR), NULL, 'embeddings', 0, 0, 0);

SET @j = JSON_OBJECT(
    'baseUri', 'PRODIDER_URL'
);
INSERT INTO `sys_agents_models` (`type`, `model`, `title`, `icon`, `docs`, `key`, `params`, `params_user`, `capabilities`, `duplicate`, `active`, `changed`) VALUES
('openai-like-embeddings', 'MODEL_NAME_HER', 'OpenAI Like Embeddings', 'ai-openai.svg', 'Use any providers comaptible with OpenAI API format.', '', CAST(@j AS CHAR), NULL, 'embeddings', 0, 0, 0);

SET @j = JSON_OBJECT(
    'client_params', JSON_OBJECT(
        'version', 'latest',
        'region', 'us-east-1',
        'credentials', JSON_OBJECT(
            'key', '{key}',
            'secret', 'AWS_BEDROCK_SECRET'
        )
    )
);
INSERT INTO `sys_agents_models` (`type`, `model`, `title`, `icon`, `docs`, `key`, `params`, `params_user`, `capabilities`, `duplicate`, `active`, `changed`) VALUES
('aws-bedrock-embeddings', 'amazon.titan-embed-text-v2:0', 'Aws Bedrock', 'ai-bedrock.svg', 'https://docs.aws.amazon.com/bedrock/latest/userguide/titan-embedding-models.html', '', CAST(@j AS CHAR), NULL, 'embeddings', 0, 0, 0);

CREATE TABLE `sys_agents_agents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(128) NOT NULL DEFAULT '',
  `title` varchar(128) NOT NULL DEFAULT '',
  `description` text NOT NULL,
  `icon` text NOT NULL,
  `model_id` int(11) NOT NULL DEFAULT 0,
  `profile_id` int(11) NOT NULL DEFAULT 0,
  `acl_levels` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `prompt_system` text NOT NULL,
  `prompt_steps` text NOT NULL,
  `prompt_output` text NOT NULL,
  `prompt_tools` text NOT NULL,
  `tools` varchar(255) NOT NULL DEFAULT '',
  `tools_max_run` int(11) NOT NULL DEFAULT 10,
  `max_turns` int(11) NOT NULL DEFAULT 0,
  `chat_ttl_min` int(11) NOT NULL DEFAULT 0,
  `limit_message` text NOT NULL,
  `max_input_chars` int(11) NOT NULL DEFAULT 0,
  `max_tokens` int(11) NOT NULL DEFAULT 0,
  `max_sessions_per_hour` int(11) NOT NULL DEFAULT 0,
  `max_sessions_per_day` int(11) NOT NULL DEFAULT 0,
  `hidden_first_message` varchar(64) NOT NULL DEFAULT '',
  `chat_history_context` int(11) NOT NULL DEFAULT 50000,
  `vector_store_id` int(11) NOT NULL,
  `trigger` enum('alert','scheduler','webhook','manual','agent','message','form-input') NOT NULL DEFAULT 'message',
  `async` tinyint(4) NOT NULL DEFAULT 0,
  `alert` varchar(192) NOT NULL DEFAULT '',
  `scheduler_cron` varchar(64) NOT NULL,
  `webhook_key` varchar(255) NOT NULL,
  `webhook_sample` text NOT NULL,
  `form_object` varchar(128) NOT NULL,
  `form_input` varchar(128) NOT NULL,
  `agent_sample` text NOT NULL,
  `message_profile_id` int(11) NOT NULL,
  `added` int(11) UNSIGNED NOT NULL DEFAULT 0,
  `active` tinyint(4) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  KEY `alert` (`alert`),
  KEY `profile_id` (`profile_id`,`message_profile_id`),
  KEY `webhook_key` (`webhook_key`(192))
);

CREATE TABLE IF NOT EXISTS `sys_agents_vector_store_data` (
  `id` int(11) NOT NULL AUTO_INCREMENT,  
  `vector_store_id` int(11) NOT NULL,
  `type` varchar(128) NOT NULL,
  `name` varchar(255) NOT NULL DEFAULT '',
  `size` int(11) NOT NULL DEFAULT 0,
  `metadata` text NOT NULL DEFAULT '',
  `settings` varchar(255) NOT NULL DEFAULT '',
  `content` longtext NOT NULL DEFAULT '',
  `status` enum('pending', 'processing','ready','error') NOT NULL DEFAULT 'pending',  
  `added` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
);

CREATE TABLE IF NOT EXISTS `sys_agents_vector_store` (
  `id` int(11) NOT NULL AUTO_INCREMENT,  
  `embedding_provider_id` int(11) NOT NULL,
  `type` varchar(128) NOT NULL,
  `title` varchar(255) NOT NULL DEFAULT '',
  `docs` text DEFAULT NULL,
  `topk` tinyint(4) DEFAULT 4,
  `params` text DEFAULT NULL,
  `params_user` text DEFAULT NULL,
  `duplicate` tinyint(4) NOT NULL DEFAULT 1,
  `changed` int(11) NOT NULL DEFAULT 0,
  `active` tinyint(4) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
);

-- 1. File
SET @j = JSON_OBJECT(
    'folder', 'vectorstore'
);
INSERT INTO sys_agents_vector_store (type, title, docs, topk, params, duplicate, changed, active)
VALUES ('file', 'File', 'Local low volume embeddings storage', 4, CAST(@j AS CHAR), 0, 0, 0);

-- 2. Pinecone
SET @j = JSON_OBJECT(
    'key', 'PINECONE_API_KEY',
    'indexUrl', 'PINECONE_INDEX_URL'
);
INSERT INTO sys_agents_vector_store (type, title, docs, topk, params, duplicate, changed, active)
VALUES ('pinecone', 'Pinecone', 'https://www.pinecone.io/', 4, CAST(@j AS CHAR), 0, 0, 0);

-- 3. Elasticsearch
SET @j = JSON_OBJECT(
    'client_params', JSON_OBJECT(
        'endpoint', 'ELASTICSEARCH-ENDPOINT',
        'key', 'API-KEY'
    ),
    'index', 'vectorstore'
);
INSERT INTO sys_agents_vector_store (type, title, docs, topk, params, duplicate, changed, active)
VALUES ('elasticsearch', 'Elasticsearch', 'https://www.elastic.co/elasticsearch/vector-database', 4, CAST(@j AS CHAR), 0, 0, 0);

-- 4. Opensearch
SET @j = JSON_OBJECT(
    'client_params', JSON_OBJECT(
        'base_uri', 'http://localhost:9200'
    ),
    'index', 'vectorstore'
);
INSERT INTO sys_agents_vector_store (type, title, docs, topk, params, duplicate, changed, active)
VALUES ('opensearch', 'Opensearch', 'Free open source fork of Elasticsearch - https://opensearch.org/', 4, CAST(@j AS CHAR), 0, 0, 0);

-- 5. Typesense
SET @j = JSON_OBJECT(
    'client_params', JSON_OBJECT(
        'api_key', 'TYPESENSE_API_KEY',
        'nodes', JSON_ARRAY(
            JSON_OBJECT(
                'host', 'TYPESENSE_NODE_HOST',
                'port', 'TYPESENSE_NODE_PORT',
                'protocol', 'TYPESENSE_NODE_PROTOCOL'
            )
        )
    ),
    'collection', 'vectorstore',
    'vectorDimension', 1024
);
INSERT INTO sys_agents_vector_store (type, title, docs, topk, params, duplicate, changed, active)
VALUES ('typesense', 'Typesense', 'https://typesense.org/', 4, CAST(@j AS CHAR), 0, 0, 0);

-- 6. Qdrant
SET @j = JSON_OBJECT(
    'collectionUrl', 'http://localhost:6333/collections/neuron-ai/',
    'key', 'QDRANT_API_KEY'
);
INSERT INTO sys_agents_vector_store (type, title, docs, topk, params, duplicate, changed, active)
VALUES ('qdrant', 'Qdrant', 'https://qdrant.tech/', 4, CAST(@j AS CHAR), 0, 0, 0);

-- 7. ChromaDB
SET @j = JSON_OBJECT(
    'collection', 'vectorstore',
    'host', 'http://localhost:8000'
);
INSERT INTO sys_agents_vector_store (type, title, docs, topk, params, duplicate, changed, active)
VALUES ('chromadb', 'ChromaDB', 'https://www.trychroma.com/products/chromadb', 5, CAST(@j AS CHAR), 0, 0, 0);

-- 8. Meilisearch
SET @j = JSON_OBJECT(
    'indexUid', 'MEILISEARCH_INDEXUID',
    'host', 'http://localhost:8000',
    'key', 'MEILISEARCH_API_KEY',
    'embedder', 'default'
);
INSERT INTO sys_agents_vector_store (type, title, docs, topk, params, duplicate, changed, active)
VALUES ('meilisearch', 'Meilisearch', 'https://www.meilisearch.com/', 5, CAST(@j AS CHAR), 0, 0, 0);

SET @j = JSON_OBJECT();
INSERT INTO sys_agents_vector_store (type, title, docs, topk, params, duplicate, changed, active)
VALUES ('mariadb', 'MariaDB', 'Embeddings in the site database. Supported on MariaDB 11.7 and newer. Rows are stored in sys_agents_vector_mariadb_1024 or sys_agents_vector_mariadb_384, matching the embedding width.', 4, CAST(@j AS CHAR), 0, 0, 0);

-- Vector tables are in mariadb.sql. The installer runs that file after this one, on MariaDB 11.7 and newer.

CREATE TABLE IF NOT EXISTS `sys_agents_tools` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` varchar(128) NOT NULL,
  `title` varchar(255) NOT NULL DEFAULT '',
  `docs` text DEFAULT NULL,
  `params` text DEFAULT NULL,
  `params_user` text DEFAULT NULL,
  `duplicate` tinyint(4) NOT NULL DEFAULT 1,
  `changed` int(11) NOT NULL DEFAULT 0,
  `active` tinyint(4) NOT NULL DEFAULT 0,
  `mcp` tinyint(4) NOT NULL DEFAULT 0,
  `mcp_members` tinyint(4) NOT NULL DEFAULT 0,
  `class_name` varchar(255) NOT NULL DEFAULT '',
  `class_file` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
);

INSERT INTO `sys_agents_tools` (`type`, `title`, `docs`, `params`, `params_user`, `duplicate`, `changed`, `active`, `class_name`, `class_file`) VALUES
('mysql_schema', 'MySQL Schema', 'This tool allows agents to understand the structure of the database, enabling them to construct intelligent queries without requiring you to hardcode table structures or relationships into the prompts. This tool essentially gives your agent the equivalent of a database administrator''s understanding of your schema, allowing it to craft queries that respect your data model and take advantage of existing indexes.  \r\nIt reads all tables by default, but it''s possible to limit it to a certain number of tables by providing the list in the `tables` parameter. By limiting the schema scope, you can create specialized agents that focus on specific areas of the site.', '{\"tables\":[]}', NULL, 0, 0, 1, '', ''),
('mysql_select', 'MySQL Select', 'Use this tool to make your agent able to run SELECT query against the database. It''s like read-only access without ability to change anything in the DB. It works the best in par of MySQL Schema tool.  \r\nNo parameters are needed for this tool.', '{}', NULL, 0, 0, 1, '', ''),
('mysql_write', 'MySQL Write', 'Use this tool to make your agent able to performs write operations against the database (INSERT, UPDATE, DELETE). It works the best in par of MySQL Schema tool.   \r\nNo parameters are needed for this tool.  \r\n**USE WITH CAUTION**', '{}', NULL, 0, 0, 0, '', ''),

('content_structure', 'Content modules structure', 'This tool allows agents to understand the structure of content modules fields,  allowing them to call content adding and editing with correct data. It provide knowledge of what content modules are available and what the fields in them, event if fields are changed in fields builder.', '{}', NULL, 0, 0, 1, 'BxDolAIToolContentStructure', ''),
('content_get', 'Content modules get', 'This tool allows agents to get info about specific content by module name and content id.', '{}', NULL, 0, 0, 1, 'BxDolAIToolContentGet', ''),
('content_search', 'Content modules search', 'This tool allows agents to search for content items based on a keyword and optional sections.', '{}', NULL, 0, 0, 1, 'BxDolAIToolContentSearch', ''),
('content_delete', 'Content modules delete', 'This tool allows agents to delete content. ', '{}', NULL, 0, 0, 1, 'BxDolAIToolContentDelete', ''),
('content_add', 'Content modules add', 'This tool allows agents to add new content. It works with the "content_structure" tool to get knowledge about content modules fields for add actions.', '{}', NULL, 0, 0, 1, 'BxDolAIToolContentAdd', ''),
('content_update', 'Content modules update', 'This tool allows agents to update existing content. It works with the "content_structure" tool to get knowledge about content modules fields for update actions.', '{}', NULL, 0, 0, 1, 'BxDolAIToolContentUpdate', ''),

('comments_get', 'Comments get', 'This tool allows agents to get comments for specific content by module name and content id.', '{}', NULL, 0, 0, 1, 'BxDolAIToolCmtsGet', ''),
('comments_add', 'Comments add', 'This tool allows agents to post comments for specific content.', '{}', NULL, 0, 0, 1, 'BxDolAIToolCmtsAdd', ''),
('comments_update', 'Comments update', 'This tool allows agents to edit comments.', '{}', NULL, 0, 0, 1, 'BxDolAIToolCmtsUpdate', ''),
('comments_delete', 'Comments delete', 'This tool allows agents to delete comments.', '{}', NULL, 0, 0, 1, 'BxDolAIToolCmtsDelete', ''),

('comment_get', 'Comment get', 'This tool allows agents to get single comment by global comment id.', '{}', NULL, 0, 0, 1, 'BxDolAIToolCmtsGetSingle', ''),

('chat_artifact_save', 'Chat artifact save', 'Save one field from the conversation into sys_agents_chat_artifacts.', '{}', NULL, 0, 0, 0, 'BxDolAIToolChatArtifactSave', ''),
('chat_goal_reached', 'Chat goal reached', 'Call once when the conversation goal is done. Fires agent_conversation_closed with reason=goal.', '{}', NULL, 0, 0, 0, 'BxDolAIToolChatGoalReached', ''),
('chat_buttons', 'Chat buttons', 'Clickable buttons under the assistant reply. Call instead of printing options in chat text.', '{}', NULL, 0, 0, 1, 'BxDolAIToolChatButtons', ''),
('chat_title', 'Chat title', 'Lets the agent name the conversation (3-6 words) once, in its first reply. Shown in the chat history list.', '{}', NULL, 0, 0, 1, 'BxDolAIToolChatTitle', ''),

('mysql_write_safe', 'MySQL Write (safe)', 'INSERT or UPDATE one row by primary key. DELETE/DROP/TRUNCATE/ALTER are blocked. Each change is snapshotted into sys_agents_sql_log (before/after JSON). Roll back with mysql_undo. Use together with MySQL Schema and MySQL Select. Do not enable the stock MySQL Write tool on the same agent.', '{}', NULL, 0, 0, 1, 'BxDolAIToolMysqlWrite', ''),
('mysql_undo', 'MySQL Undo', 'Roll back the last mysql_write snapshot (scope=last) or all snapshots in this chat (scope=session), newest first. UPDATE restores before_json. INSERT deletes that primary key internally. Already-undone rows are skipped. Attach to the same agent as MySQL Write (safe).', '{}', NULL, 0, 0, 1, 'BxDolAIToolMysqlUndo', ''),

('prompt_feedback', 'Prompt feedback', 'Call when the user says the previous reply was wrong, corrects you, or you notice you broke a rule. Writes one paste-ready markdown case into sys_agents_prompt_feedback.markdown: question, wrong answer, correction, why, expected behavior, suggested prompt rule, excerpt, and the prompt that was active. Do not mention the log to the visitor.', '{}', NULL, 0, 0, 1, 'BxDolAIToolPromptFeedback', ''),
('mockup_upsert', 'Mockup upsert', 'Save a NEO mockup JSON tree (view/row/text/image/icon/button) onto a get_mockup_block service page block. The tree is stored in sys_pages_blocks_data and rendered by the NEO app as a mockup block. Add a "get_mockup_block" service block (system / get_mockup_block / TemplServices) to the page first. Do not use MySQL Write for mockups.', '{}', NULL, 0, 0, 1, 'BxDolAIToolMockup', ''),
('splash_update', 'Splash update', 'Read or change the guest splash of Studio > Designer > Splash: the switch and code of the site and of each app (web, iOS, Android). Refuses scripts, frames and inline event handlers. Each change is snapshotted into sys_agents_sql_log, so MySQL Undo rolls it back.', '{}', NULL, 0, 0, 1, 'BxDolAIToolSplash', ''),
('agent_create', 'Agent create', 'Create or update a Studio agent (sys_agents_agents). Do not use mysql_write on that table. action=catalog|create|update. Never ask for numeric profile_id — catalog.profile_buttons as chat_buttons, then profile=Name or profile_new=Name; create without a profile is refused. preset=comment_reply for comment-reply alert agents.', '{}', NULL, 0, 0, 1, 'BxDolAIToolAgentCreate', '');

-- The MCP server (/api/mcp, BxDolMcpServer): `mcp` gives a tool to operators, `mcp_members` to every member, which
-- only a tool made for it can be (BxDolAITool::isMemberSafe()), apart from `active` (agents). Studio > Agents > Tools
-- switches them; a tool whose code says no (BxDolAIToolFactory::isMcpAllowed()) is never given.
-- Operators start with the tools the operator agent has.
UPDATE `sys_agents_tools` SET `mcp` = 1 WHERE `type` IN ('content_structure', 'content_search', 'content_get', 'comments_get', 'mysql_schema', 'mysql_select', 'mysql_write_safe', 'mysql_undo', 'agent_create', 'mockup_upsert', 'splash_update');

CREATE TABLE IF NOT EXISTS `sys_agents_chat_history` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `thread_id` varchar(255) NOT NULL,
  `ip` bigint(20) unsigned NOT NULL DEFAULT 0,
  `messages` longtext NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `closed_reason` varchar(16) NOT NULL DEFAULT '',
  `title` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_thread_id` (`thread_id`(192)),
  KEY `ip_created` (`ip`, `created_at`)
);

CREATE TABLE IF NOT EXISTS `sys_agents_chat_artifacts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `history_id` int(11) NOT NULL,
  `field_name` varchar(64) NOT NULL,
  `field_value` text NOT NULL,
  `updated_at` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `history_field` (`history_id`, `field_name`),
  KEY `history_id` (`history_id`)
);

CREATE TABLE IF NOT EXISTS `sys_agents_chat_images` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `profile_id` int(10) unsigned NOT NULL,
  `remote_id` varchar(128) NOT NULL,
  `path` varchar(255) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `mime_type` varchar(128) NOT NULL,
  `ext` varchar(32) NOT NULL,
  `size` bigint(20) NOT NULL,
  `dimensions` varchar(24) NOT NULL,
  `added` int(11) NOT NULL,
  `modified` int(11) NOT NULL,
  `private` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `remote_id` (`remote_id`)
);

CREATE TABLE IF NOT EXISTS `sys_agents_sql_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `agent_id` int(11) NOT NULL DEFAULT 0,
  `profile_id` int(11) NOT NULL DEFAULT 0,
  `thread_id` varchar(255) NOT NULL DEFAULT '',
  `op` varchar(16) NOT NULL DEFAULT '',
  `table_name` varchar(128) NOT NULL DEFAULT '',
  `pk_name` varchar(64) NOT NULL DEFAULT '',
  `pk_value` varchar(64) NOT NULL DEFAULT '',
  `sql_text` mediumtext NOT NULL,
  `before_json` longtext DEFAULT NULL,
  `after_json` longtext DEFAULT NULL,
  `undone` int(11) NOT NULL DEFAULT 0,
  `added` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `thread_id` (`thread_id`(191)),
  KEY `agent_id` (`agent_id`),
  KEY `table_pk` (`table_name`(64), `pk_name`(64), `pk_value`(63))
);

CREATE TABLE IF NOT EXISTS `sys_agents_activity` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `agent_id` int(11) unsigned NOT NULL DEFAULT 0,
  `profile_id` int(11) unsigned NOT NULL DEFAULT 0,
  `trigger` varchar(32) NOT NULL DEFAULT '',
  `thread_id` varchar(255) NOT NULL DEFAULT '',
  `tool` varchar(64) NOT NULL DEFAULT '',
  `action` varchar(32) NOT NULL DEFAULT '',
  `unit` varchar(128) NOT NULL DEFAULT '',
  `object_id` int(11) unsigned NOT NULL DEFAULT 0,
  `object_url` varchar(1024) NOT NULL DEFAULT '',
  `object_title` varchar(255) NOT NULL DEFAULT '',
  `summary` text,
  `details` mediumtext,
  `ok` tinyint(1) NOT NULL DEFAULT 1,
  `added` int(11) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `agent_added` (`agent_id`, `added`),
  KEY `thread_id` (`thread_id`(191))
);

CREATE TABLE IF NOT EXISTS `sys_agents_prompt_feedback` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `agent_id` int(11) NOT NULL DEFAULT 0,
  `agent_name` varchar(255) NOT NULL DEFAULT '',
  `profile_id` int(11) NOT NULL DEFAULT 0,
  `thread_id` varchar(255) NOT NULL DEFAULT '',
  `history_id` int(11) NOT NULL DEFAULT 0,
  `category` varchar(32) NOT NULL DEFAULT 'other',
  `severity` varchar(16) NOT NULL DEFAULT 'medium',
  `user_question` mediumtext NOT NULL,
  `wrong_answer` mediumtext NOT NULL,
  `user_correction` mediumtext NOT NULL,
  `error_reason` mediumtext NOT NULL,
  `expected_behavior` mediumtext NOT NULL,
  `suggested_prompt_rule` mediumtext NOT NULL,
  `conversation_excerpt` mediumtext DEFAULT NULL,
  `prompt_system` mediumtext DEFAULT NULL,
  `prompt_hash` varchar(64) NOT NULL DEFAULT '',
  `markdown` mediumtext NOT NULL,
  `added` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `agent_id` (`agent_id`),
  KEY `thread_id` (`thread_id`(191)),
  KEY `added` (`added`),
  KEY `prompt_hash` (`prompt_hash`)
);

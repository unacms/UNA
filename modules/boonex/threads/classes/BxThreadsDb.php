<?php defined('BX_DOL') or die('hack attempt');

class BxThreadsDb extends BxDolModuleDb
{
    // Roots store NULL and resolve to their own ID, so publishing never needs a second write.
    private const FIELDS = 'p.id,p.parent_id,COALESCE(p.root_id,p.id) AS root_id,p.author,p.body,p.created,p.updated,p.revision,p.deleted';

    public function post(int $id): array
    {
        return $this->getRow('SELECT ' . self::FIELDS . ' FROM bx_threads_posts p WHERE p.id=:id', compact('id')) ?: [];
    }

    public function page(int $parent, int $cursor, bool $back, int $limit): array
    {
        $params = [];
        $where = 'p.parent_id IS NULL';
        if ($parent) {
            $where = 'p.parent_id=:parent';
            $params['parent'] = $parent;
        }
        // Newest roots first. Direct replies read in conversation order.
        $ascending = (bool)$parent !== $back;
        $order = $ascending ? 'ASC' : 'DESC';
        if ($cursor) {
            $where .= $ascending ? ' AND p.id>:cursor' : ' AND p.id<:cursor';
            $params['cursor'] = $cursor;
        }
        // A root belongs in the feed only while its conversation has live content.
        // Inside a thread retain deleted parents as paths to deeper replies.
        $children = $parent ? 'c.parent_id=p.id' : 'c.root_id=p.id AND c.deleted=0';
        return $this->getAll('SELECT ' . self::FIELDS . " FROM bx_threads_posts p
            WHERE $where AND (p.deleted=0 OR 1=(SELECT 1 FROM bx_threads_posts c WHERE $children LIMIT 1))
            ORDER BY p.id $order LIMIT $limit", $params);
    }

    public function publish(int $author, string $body, string $request, int $parent = 0, int $revision = 0): int
    {
        $params = compact('author', 'body', 'request');
        $source = 'NULL,NULL';
        if ($parent) {
            $source = 'p.id,COALESCE(p.root_id,p.id) FROM bx_threads_posts p
                WHERE p.id=:parent AND p.deleted=0 AND p.revision=:revision';
            $params += compact('parent', 'revision');
        }
        $written = $this->query("INSERT IGNORE INTO bx_threads_posts (author,body,request_id,created,updated,parent_id,root_id)
            SELECT :author,:body,:request,UNIX_TIMESTAMP(),UNIX_TIMESTAMP(),$source", $params);
        return $written ? (int)$this->lastId() : 0;
    }

    public function edit(int $id, int $author, int $revision, string $body): bool
    {
        return (bool)$this->query("UPDATE bx_threads_posts SET body=:body,updated=UNIX_TIMESTAMP(),revision=revision+1
            WHERE id=:id AND author=:author AND revision=:revision AND deleted=0", compact('id', 'author', 'revision', 'body'));
    }

    public function remove(int $id, int $author, int $revision): bool
    {
        return (bool)$this->query("UPDATE bx_threads_posts SET body='',author=0,deleted=1,updated=UNIX_TIMESTAMP(),revision=revision+1
            WHERE id=:id AND author=:author AND revision=:revision AND deleted=0", compact('id', 'author', 'revision'));
    }

    public function removeProfile(int $author): void
    {
        if ($author > 0) {
            $this->query("UPDATE bx_threads_posts SET body='',author=0,deleted=1,updated=UNIX_TIMESTAMP(),revision=revision+1
                WHERE author=:author AND deleted=0", compact('author'));
        }
    }
}

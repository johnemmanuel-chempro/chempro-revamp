<?php
namespace Opencart\System\Library\Cache;
/**
 * Class Redis
 *
 * @package Opencart\System\Library\Cache
 */
class Redis {
	/**
	 * @var \Redis
	 */
	private \Redis $redis;
	/**
	 * @var int
	 */
	private int $expire;

	/**
	 * Constructor
	 *
	 * @param int $expire
	 */
	public function __construct(int $expire = 3600) {
		$this->expire = $expire;

		$this->redis = new \Redis();
		$this->redis->pconnect(CACHE_HOSTNAME, CACHE_PORT);
		$this->redis->auth(CACHE_PASSWORD);
	}

	/**
	 * Get
	 *
	 * @param string $key
	 *
	 * @return mixed
	 */
	public function get(string $key) {
		$data = $this->redis->get(CACHE_PREFIX . $key);

		return json_decode($data, true);
	}

	/**
	 * Set
	 *
	 * @param string $key
	 * @param mixed  $value
	 * @param int    $expire
	 *
	 * @return void
	 */
	public function set(string $key, $value, int $expire = 0): void {
		if (!$expire) {
			$expire = $this->expire;
		}

		$status = $this->redis->set(CACHE_PREFIX . $key, json_encode($value));

		if ($status) {
			$this->redis->expire(CACHE_PREFIX . $key, $expire);
		}
	}

	/**
	 * Delete
	 *
	 * @param string $key
	 *
	 * @return void
	 */
	public function delete(string $key): void {
		$this->redis->del(CACHE_PREFIX . $key);
		  // Delete all keys matching prefix (e.g. "topic.*" catches "topic.abc123hash")
		  // This mirrors how file cache uses glob('cache.topic.*') to clear related entries
		  $iterator = null;

		  while ($iterator !== 0) {
		   $keys = $this->redis->scan($iterator, CACHE_PREFIX . $key . '.*', 100);

		   if ($keys !== false && !empty($keys)) {
		    $this->redis->del($keys);
		   }
		  }


	}
}

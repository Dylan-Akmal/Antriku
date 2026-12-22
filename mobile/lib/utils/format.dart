String _two(int value) => value.toString().padLeft(2, '0');

/// 17:05
String clock(DateTime time) => '${_two(time.hour)}:${_two(time.minute)}';

/// 17:05:09
String clockWithSeconds(DateTime time) => '${clock(time)}:${_two(time.second)}';
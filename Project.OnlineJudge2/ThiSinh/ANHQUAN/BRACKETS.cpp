#include <bits/stdc++.h>
#define name "BRACKETS"

using namespace std;

void load()
{
    cin.tie(0)->sync_with_stdio(0);
    if (fopen(name".inp", "r")) {
        freopen(name".inp", "r", stdin);
        freopen(name".out", "w", stdout);
    }
}

int t;
string s;

void input()
{
    cin >> t;
}

string solve(string s)
{
    stack<int> st;
    for (int i = 0; i < s.length(); i++) {
        if (s[i] == '(' || s[i] == '[' || s[i] == '{') st.push(s[i]);
        else {
            if (st.empty()) return "NO";
            char top = st.top();
            if ((top == '(' && s[i] == ')') || (top == '[' && s[i] == ']') || (top == '{' && s[i] == '}')) {
                st.pop();
            }
            else return "NO";
        }
    }

    if (!st.empty()) return "NO";
    return "YES";
}

int main()
{
    load();
    input();

    for (int i = 1; i <= t; i++) {
        cin >> s;
        cout << solve(s) << "\n";
    }

    return 0;
}

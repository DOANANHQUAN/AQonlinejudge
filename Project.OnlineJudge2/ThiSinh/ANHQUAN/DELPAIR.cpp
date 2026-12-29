#include <bits/stdc++.h>
#define name "DELPAIR"

using namespace std;

void load()
{
    cin.tie(0)->sync_with_stdio(0);
    if (fopen(name".inp", "r")) {
        freopen(name".inp", "r", stdin);
        freopen(name".out", "w", stdout);
    }
}

string s;

void input()
{
    cin >> s;
}

void solve()
{
    stack<char> st;
    st.push(s[0]);
    for (int i = 1; i < s.length(); i++) {
        if (!st.empty() && s[i] == st.top()) st.pop();
        else {
            st.push(s[i]);
        }
    }

    string ans = "";
    while (!st.empty()) {
        ans = st.top() + ans;
        st.pop();
    }

    cout << ans;
}

int main()
{
    load();
    input();
    solve();
    return 0;
}
